<?php

namespace App\Http\Requests;

use App\Models\Contract;
use App\Models\Item;
use App\Models\Vendor;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Unique;

class SaveContractRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = [
            'contract_number' => ['required', 'string', 'max:255', $this->uniqueNumberPerVendor()],
            'valid_from'      => 'required|date',
            'valid_to'        => 'nullable|date|after_or_equal:valid_from',
            'currency'        => 'nullable|string|max:10',
            'status'          => 'nullable|string|in:active,inactive',
            'notes'           => 'nullable|string',
            'lines'           => 'nullable|array',
            'lines.*.item_id' => ['required', Item::existsRule()],
            'lines.*.price_uom' => 'nullable|string|max:20',
            'lines.*.free_goods_rule' => 'nullable|array',
            'lines.*.free_goods_rule.buy' => 'required_with:lines.*.free_goods_rule|integer|min:1',
            'lines.*.free_goods_rule.get' => 'required_with:lines.*.free_goods_rule|integer|min:1',
            'lines.*.notes'   => 'nullable|string',
            'lines.*.tiers'   => 'required|array|min:1',
            'lines.*.tiers.*.min_qty' => 'required|integer|min:0',
            'lines.*.tiers.*.agreed_price' => 'required|integer|min:0',
        ];

        if ($this->isMethod('post')) {
            $rules['vendor_id'] = ['required', Vendor::existsRule()];
        }

        return $rules;
    }

    /** A number is used once per vendor, inactive contracts included. */
    private function uniqueNumberPerVendor(): Unique
    {
        $contract = $this->route('contract');
        $vendorId = $contract?->vendor_id ?? $this->input('vendor_id');

        return Contract::uniqueRule('contract_number')
            ->where('vendor_id', is_numeric($vendorId) ? (int) $vendorId : 0)
            ->ignore($contract?->id);
    }

    /**
     * Each line's tiers must have distinct `min_qty` values.
     *
     * We check this ourselves (not with `distinct`) because that rule validates
     * the field across the whole payload, not within each line. A duplicate
     * also hits the (contract_line_id, min_qty) unique index at the DB layer,
     * but a translated validation error is friendlier.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $this->validatePriceUnits($validator);

            foreach ((array) $this->input('lines', []) as $lineIndex => $line) {
                $quantities = array_map('intval', array_column($line['tiers'] ?? [], 'min_qty'));
                $duplicates = array_unique(array_diff_assoc($quantities, array_unique($quantities)));

                foreach ($duplicates as $qty) {
                    $validator->errors()->add(
                        "lines.{$lineIndex}.tiers",
                        __('app.errors.duplicate_tier', ['line' => $lineIndex + 1, 'qty' => $qty]),
                    );
                }
            }
        });
    }

    /** A price unit must be one the item can convert, or nothing could be compared with it. */
    private function validatePriceUnits(Validator $validator): void
    {
        // Shape errors are already reported by the rules; only check well-formed lines.
        $lines = array_filter(
            (array) $this->input('lines', []),
            fn ($line) => is_array($line) && is_string($line['price_uom'] ?? null) && trim($line['price_uom']) !== ''
                && is_numeric($line['item_id'] ?? null),
        );

        if ($lines === []) {
            return;
        }

        $items = Item::whereIn('id', array_column($lines, 'item_id'))->get()->keyBy('id');

        foreach ($lines as $lineIndex => $line) {
            $item = $items->get((int) $line['item_id']);

            if ($item !== null && $item->toBaseUnits(1.0, $line['price_uom']) === null) {
                $validator->errors()->add(
                    "lines.{$lineIndex}.price_uom",
                    __('app.errors.invalid_price_uom', ['line' => $lineIndex + 1, 'item' => $item->name]),
                );
            }
        }
    }

    /** @return array<string, string> Translated field names for validation messages. */
    public function attributes(): array
    {
        return collect([
            'vendor_id'                    => 'vendor',
            'contract_number'              => 'contract_number',
            'valid_from'                   => 'valid_from',
            'valid_to'                     => 'valid_to',
            'status'                       => 'status',
            'lines.*.item_id'              => 'select_item',
            'lines.*.price_uom'            => 'price_uom',
            'lines.*.free_goods_rule.buy'  => 'buy_qty',
            'lines.*.free_goods_rule.get'  => 'free_qty',
            'lines.*.tiers'                => 'tiers',
            'lines.*.tiers.*.min_qty'      => 'min_qty',
            'lines.*.tiers.*.agreed_price' => 'agreed_price',
        ])->map(fn (string $key) => __("app.contracts.{$key}"))->all();
    }
}
