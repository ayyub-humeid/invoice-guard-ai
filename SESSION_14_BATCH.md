# Session 14 — Batch (Invoice Grouping)

> A UX improvement: group invoices into **batches** so users process them in
> context (weekly/vendor/shipment) instead of a flat stream. Matches real-world
> accounting workflow: "October week 2 - Al-Rayan shipment" is how people think.

---

## What it is

A `Batch` is a lightweight container for related invoices. It holds metadata
(name, description, notes) and rolls up metrics (invoice count, flagged lines,
total overcharge). An invoice **may** belong to a batch; a batch is never
required (backward compatibility).

## Hard rules

1. Batch is OPTIONAL — invoices without a batch still work as before.
2. An invoice belongs to at most ONE batch (nullable `batch_id` FK on invoices).
3. Batch metrics are DERIVED from invoices.lines, never stored on the batch.
4. Deleting a batch does NOT delete invoices — it detaches them (SET NULL).
5. Batch status is derived from invoice statuses:
   - `open` — any invoice still processing/needing review
   - `under_review` — all invoices extracted, at least one undecided
   - `closed` — all invoices posted/approved/rejected
   - `archived` — manually archived by user
6. Only Admin or the creator can archive/delete a batch.
7. All business logic in `BatchService`; controllers thin per CLAUDE.md rule 9.

## Schema

```sql
CREATE TABLE batches (
    id BIGSERIAL PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT NULL,
    notes TEXT NULL,
    vendor_id BIGINT NULL REFERENCES vendors(id) ON DELETE SET NULL,
    status VARCHAR(20) NOT NULL DEFAULT 'open',
    created_by BIGINT NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
    created_at TIMESTAMP NOT NULL,
    updated_at TIMESTAMP NOT NULL,
    archived_at TIMESTAMP NULL,
    INDEX (status),
    INDEX (created_by),
    INDEX (vendor_id)
);

ALTER TABLE invoices
    ADD COLUMN batch_id BIGINT NULL REFERENCES batches(id) ON DELETE SET NULL,
    ADD INDEX (batch_id);
```

## Backend

- `app/Models/Batch.php` — fillable name/description/notes/vendor_id/status/created_by/archived_at.
  Relations: `invoices()` hasMany, `creator()` belongsTo User, `vendor()` belongsTo.
- `app/Enums/BatchStatus.php` — Open, UnderReview, Closed, Archived.
- `app/Services/BatchService.php` —
  - `list(?string $search, ?string $status, int $perPage)` paginator
  - `create(array $data, User $actor): Batch`
  - `update(Batch $batch, array $data): Batch`
  - `archive(Batch $batch, User $actor): void`
  - `moveInvoice(Invoice $invoice, ?Batch $batch, User $actor): void`
  - `metrics(Batch $batch): array` — counts, overcharge, progress
- `app/Http/Controllers/BatchController.php` — index, show, store, update, destroy, archive.
- Update `InvoiceService::upload($files, ?int $batchId = null)` — pass batch_id through.

## Frontend

- `resources/js/Pages/Batches/Index.tsx` — card list of batches with metrics.
- `resources/js/Pages/Batches/Show.tsx` — one batch: metadata + invoice list + rollup header.
- `resources/js/Pages/Invoices/Index.tsx` — add optional "Batch" filter column + batch filter chip.
- Upload modal — optional "Add to batch" dropdown + "Create new batch" inline.
- Nav: add "Batches" entry between "Invoices" and "Vendors".

## Tests (mirror tests — real logic, no business mocks)

- `BatchCreationTest` — create batch, defaults, validation, creator recorded.
- `BatchInvoiceRelationTest` — invoice belongs to batch; batch has many invoices; delete batch detaches invoices.
- `BatchMetricsTest` — derived counts across real invoices with real lines.
- `BatchLifecycleTest` — status transitions driven by invoice states.
- `BatchUploadTest` — upload files into a batch end-to-end.
- `BatchMoveInvoiceTest` — move invoice between batches; event logged.
- `BatchAuthorizationTest` — only creator or Admin can archive/delete.

## Translations

`batches.*` and `batch.status_labels.*` keys added to en/ar.

## Postponed into this session (noted 2026-12-01)

1. **VAT is missing from invoice totals.** Totals are the sum of the lines
   (3,440.00 shown against 3,990.40 on the paper sample).
2. **A wrongly flagged duplicate cannot be cleared.** The only way out is to
   delete the invoice; it needs a "not a duplicate" action.
3. **The receiving and inventory buttons on the review page are broken.**
   Receiving has only a POST route and the inventory pages do not exist.
4. **A failed extraction retry may duplicate lines.** `ProcessInvoiceJob`
   retries from `extracting`, and `InvoiceExtractionService::extract()`
   creates lines outside a transaction (found by reading the code, not
   reproduced).

## Accept

- Users can upload invoices into a named batch.
- Batch page shows aggregated metrics (overcharge total, invoice count, progress).
- Deleting a batch preserves its invoices.
- Invoices without a batch keep working exactly as before.
- Arabic RTL renders correctly.
- All tests pass against the real PG database.
