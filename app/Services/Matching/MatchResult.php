<?php

namespace App\Services\Matching;

/**
 * Immutable outcome of ItemMatchingService::matchLine().
 *
 * outcome:
 *   'matched' → confidence >= 0.85; auto-accept (line → matched)
 *   'review'  → 0.50 < confidence < 0.85; itemId kept as a candidate (line → review_needed)
 *   'unknown' → nothing cleared the 0.50 floor (line → not_found)
 *
 * method: 'alias' | 'fuzzy' | 'embedding' | 'none'
 */
final readonly class MatchResult
{
    public function __construct(
        public ?int $itemId,
        public float $confidence,
        public string $method,
        public string $outcome,
    ) {}

    public static function matched(int $itemId, float $confidence, string $method): self
    {
        return new self($itemId, $confidence, $method, 'matched');
    }

    public static function review(int $itemId, float $confidence, string $method): self
    {
        return new self($itemId, $confidence, $method, 'review');
    }

    public static function unknown(float $confidence = 0.0): self
    {
        return new self(null, $confidence, 'none', 'unknown');
    }

    public function isMatched(): bool
    {
        return $this->outcome === 'matched';
    }
}
