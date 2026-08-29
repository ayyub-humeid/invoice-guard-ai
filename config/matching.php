<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Item Matching — CLOSED-loop pipeline tuning (Session 8)
    |--------------------------------------------------------------------------
    |
    | These knobs drive ItemMatchingService: how an invoice line's raw text is
    | resolved to a catalog item, and how the billed price is compared against
    | the agreed contract price. All money values are integer minor units per
    | the CLAUDE.md convention.
    |
    */

    // pg_trgm similarity() floor (0..1) for accepting a fuzzy name match.
    'trgm_threshold' => (float) env('MATCHING_TRGM_THRESHOLD', 0.45),

    // pgvector cosine-similarity floor (0..1, = 1 - cosine distance) for a
    // semantic embedding match.
    'vector_threshold' => (float) env('MATCHING_VECTOR_THRESHOLD', 0.75),

    // When an item is resolved by fuzzy/vector search with at least this much
    // confidence, persist a vendor_item_alias so the next invoice from the same
    // vendor resolves instantly and deterministically (the "closed loop").
    'alias_autocreate_confidence' => (float) env('MATCHING_ALIAS_CONFIDENCE', 0.90),

    // Price tolerance applied to the EXPECTED line total before flagging a
    // mismatch. Effective tolerance = max(floor, expected_total * bp / 10000).
    'price_tolerance_bp' => (int) env('MATCHING_PRICE_TOLERANCE_BP', 50), // 0.50%
    'price_tolerance_floor' => (int) env('MATCHING_PRICE_TOLERANCE_FLOOR', 1),

    // Dimensionality of the items.embedding vector column (see the items
    // migration: `vector(1536)`). Must match exactly or the insert cast fails.
    'embedding_dimensions' => (int) env('MATCHING_EMBEDDING_DIMENSIONS', 1536),

    // Regenerate an item's embedding automatically when it is created or its
    // name changes. Disabled in the test suite (see phpunit.xml) so unrelated
    // tests never touch the embeddings API.
    'auto_embed' => (bool) env('MATCHING_AUTO_EMBED', true),

];
