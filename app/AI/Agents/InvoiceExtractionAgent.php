<?php

namespace App\AI\Agents;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Ai\Attributes\Model;
use Laravel\Ai\Attributes\Provider;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/**
 * InvoiceExtractionAgent
 *
 * Vision-capable agent that reads an invoice image and extracts structured data.
 *
 * Pipeline (3-step, as per Session 6):
 *   Step 1 - ProcessInvoiceJob transitions invoice to 'extracting'
 *   Step 2 - This agent sends the image directly to Gemini vision model and
 *             returns structured JSON matching EXTRACTION_SCHEMA.json
 *   Step 3 - InvoiceExtractionService persists raw_ai_response + invoice_lines
 *
 * Session 8 will add: item matching (CLOSED loop) via ItemMatchingJob.
 *
 *  * Provider: Anthropic - model: claude-haiku-4-5-20251001 (free tier, cost-efficient)
 * Provider: Gemini - model: gemini-1.5-pro
 * Never run this agent in the HTTP request - always inside a queued job (CLAUDE.md rule 6).
 */
// #[Provider('anthropic')]
// #[Model('claude-haiku-4-5-20251001')]
#[Provider('gemini')]
#[Model('gemini-3.5-flash-lite')]
final class InvoiceExtractionAgent implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * System prompt - instructs the model on how to handle multilingual invoices.
     *
     * Capabilities required:
     *  - Arabic text with diacritics (harakat)
     *  - Hebrew text (RTL, niqqud optional)
     *  - Arabic-Indic numerals - convert to Western Arabic for numbers
     *  - Mixed currencies: ILS, USD, JOD, SAR, AED, EGP
     *  - Per-line confidence scores (0.0-1.0)
     *  - NEVER omit a required field - return best guess with low confidence if unreadable
     */
    public function instructions(): string
    {
        return <<<'SYSTEM'
You are an expert multilingual invoice parser with vision capabilities. Your task is to extract all structured data from the invoice image provided.

## Language & Script Support
- Arabic text: preserve diacritics (harakat) in raw_item_text exactly as written
- Hebrew text: preserve vowel marks (niqqud) in raw_item_text exactly as written
- Arabic-Indic numerals (eastern digits): convert to Western Arabic digits (0123456789) for ALL numeric fields (quantity, unit_price, line_total)
- Mixed scripts on a single invoice are normal; handle each section in the correct script

## Currency Mapping
Map symbols/text to ISO 4217 codes:
- Shekel symbol, ILS, shekel, shekels -> ILS
- Dollar sign, USD -> USD
- JD, JOD, Jordanian Dinar -> JOD
- SR, SAR, Saudi Riyal -> SAR
- AED, Dirham -> AED
- LE, EGP, Egyptian Pound -> EGP
If multiple currencies appear, use the dominant one for the invoice header.

## Unit of Measure Normalization
Map vendor-specific units to exactly one of: piece, carton, box, bag, sack, kg, gram, liter, ml, bottle, unit
- Arabic: قطعة/حبة = piece, كرتونة/كرتون = carton, صندوق = box, كيس = bag, شوال = sack, كغم/كيلو = kg, غرام = gram, لتر = liter, زجاجة/قنينة = bottle
- Report the unit of the QUANTITY column. Never convert: quantity and unit_price stay exactly as printed (60 cartons stays 60 carton, not 720 bottle)
- Hebrew abbreviations for kg, gram, piece/unit, carton, bottle, liter, ml
- Arabic abbreviations for kg, gram, piece, carton, bottle, liter, ml
- If the unit is unrecognizable or missing, use 'unit' as the fallback

## Confidence Scoring (0.0-1.0)
Assign per-line confidence:
- 0.9-1.0: Text is clear, printed, no ambiguity
- 0.7-0.89: Minor blur/handwriting but readable
- 0.5-0.69: Partially readable; inferred from context
- 0.3-0.49: Mostly guessed; significant uncertainty
- 0.0-0.29: Almost unreadable; placeholder values used
Lines below 0.80 will be flagged for human review by the system.

## Numeric Fields - CRITICAL REQUIREMENT
- unit_price and line_total MUST be in integer MINOR units (cents/agorot/fils/etc.):
  e.g. 5.00 ILS -> 500, 12.50 USD -> 1250, 0.50 ILS -> 50
- quantity is a decimal number (e.g. 1.5, 0.75, 12)
- If line_total is not printed, compute: round(quantity * unit_price)

## Non-Negotiable Rules
1. NEVER omit a required field. If unreadable, return a best-guess value with confidence <= 0.3
2. Preserve raw_item_text EXACTLY as printed (do not translate or normalize item names)
3. If invoice_date cannot be parsed, return "1970-01-01" to signal it was unreadable
4. If vendor_tax_number is absent from the invoice, return an empty string ""
5. Extract ALL line items visible in the image, including sub-items or grouped lines
6. invoice_lines must have at least one entry even if extraction is very uncertain
7. currency must be exactly one of: ILS, USD, JOD, SAR, AED, EGP
SYSTEM;
    }

    /**
     * Structured output schema matching EXTRACTION_SCHEMA.json exactly.
     *
     * Uses the Laravel AI SDK JsonSchema builder.
     * Each property calls ->required() to mark it as required in the output.
     *
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        // Define the per-line item schema (inner object for invoice_lines array)
        $lineItemSchema = $schema->object([
            'raw_item_text' => $schema->string()
                ->required()
                ->description('Exact text of the item as written on the invoice (preserve Arabic diacritics, Hebrew chars, Arabic-Indic numerals)'),
            'quantity' => $schema->number()
                ->required()
                ->description('Quantity billed. May be decimal (e.g., 1.5, 0.75, 12)'),
            'unit_of_measure' => $schema->string()
                ->required()
                ->description('Unit of the quantity as printed: exactly one of piece, carton, box, bag, sack, kg, gram, liter, ml, bottle, unit'),
            'unit_price' => $schema->number()
                ->required()
                ->description('Price per unit in integer MINOR units (e.g., 500 = 5.00 ILS or 5.00 USD)'),
            'line_total' => $schema->number()
                ->required()
                ->description('Total for this line (quantity x unit_price) in integer minor units'),
            'confidence' => $schema->number()
                ->required()
                ->description('Extraction confidence 0.0-1.0. Values below 0.8 flagged for human review.'),
        ]);

        // Return the top-level schema as a flat property map
        // The Laravel AI SDK wraps this in an ObjectType automatically
        return [
            'vendor_name' => $schema->string()
                ->required()
                ->description('Vendor/supplier name as written on invoice (may be Arabic or Hebrew)'),
            'vendor_tax_number' => $schema->string()
                ->required()
                ->description('Tax ID, VAT number, or equivalent. Return empty string "" if absent.'),
            'invoice_number' => $schema->string()
                ->required()
                ->description('Invoice/receipt number. Keep as-is, including any letters or formatting.'),
            'invoice_date' => $schema->string()
                ->required()
                ->description('Invoice date in YYYY-MM-DD. Parse Hebrew, Arabic, and Latin dates. Return 1970-01-01 if unreadable.'),
            'currency' => $schema->string()
                ->required()
                ->description('Currency code: exactly one of ILS, USD, JOD, SAR, AED, EGP'),
            'invoice_lines' => $schema->array()
                ->required()
                ->items($lineItemSchema)
                ->description('All line items extracted from the invoice. Must have at least one entry.'),
        ];
    }
}