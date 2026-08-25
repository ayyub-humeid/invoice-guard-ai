<?php

namespace Database\Factories;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\InvoiceEvent>
 */
class InvoiceEventFactory extends Factory
{
    private static array $transitions = [
        ['from' => null,           'to' => 'pending',     'type' => 'submitted'],
        ['from' => 'pending',      'to' => 'processing',  'type' => 'ai_queued'],
        ['from' => 'processing',   'to' => 'matched',     'type' => 'ai_extracted'],
        ['from' => 'processing',   'to' => 'mismatched',  'type' => 'ai_extracted'],
        ['from' => 'mismatched',   'to' => 'approved',    'type' => 'approved'],
        ['from' => 'mismatched',   'to' => 'rejected',    'type' => 'rejected'],
        ['from' => 'matched',      'to' => 'approved',    'type' => 'approved'],
        ['from' => 'pending',      'to' => 'duplicate',   'type' => 'duplicate_detected'],
    ];

    public function definition(): array
    {
        $transition = fake()->randomElement(self::$transitions);
        $isSystem   = in_array($transition['type'], ['ai_queued', 'ai_extracted', 'duplicate_detected']);

        return [
            'invoice_id'  => Invoice::factory(),
            // Null actor for system-generated events per CLAUDE.md rule 7 discussion.
            'actor_id'    => $isSystem ? null : User::factory(),
            'event_type'  => $transition['type'],
            'from_status' => $transition['from'],
            'to_status'   => $transition['to'],
            'metadata'    => null,
            'created_at'  => now(),
        ];
    }

    /** System-generated event (no human actor). */
    public function system(): static
    {
        return $this->state([
            'actor_id'   => null,
            'event_type' => 'ai_extracted',
            'from_status' => 'processing',
            'to_status'   => 'matched',
        ]);
    }

    /** Human approval event. */
    public function approved(): static
    {
        return $this->state([
            'event_type'  => 'approved',
            'from_status' => 'mismatched',
            'to_status'   => 'approved',
        ]);
    }
}
