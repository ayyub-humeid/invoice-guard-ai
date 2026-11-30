<?php

namespace App\Enums;

use Illuminate\Support\Collection;

enum InvoiceStatus: string
{
    // ── Upload & Extraction pipeline ──
    case Uploaded         = 'uploaded';
    case Queued           = 'queued';
    case Extracting       = 'extracting';
    case Extracted        = 'extracted';
    case ExtractionFailed = 'extraction_failed';

    // ── Matching pipeline ──
    case Matching         = 'matching';
    case NeedsReview      = 'needs_review';
    case Matched          = 'matched';

    // ── Duplicate detection ──
    case DuplicateSuspect = 'duplicate_suspect';

    // ── Approval pipeline (line-derived) ──
    case OnHold            = 'on_hold';
    case PartiallyApproved = 'partially_approved';
    case Rejected          = 'rejected';

    // ── Final (line-derived) ──
    case Posted = 'posted';

    /**
     * Status values grouped by what the user has to do, for the workspace tabs.
     *
     * @return array<string, list<string>>
     */
    public static function workViews(): array
    {
        $values = fn (self ...$cases) => array_map(fn (self $c) => $c->value, $cases);

        return [
            'action' => $values(
                self::NeedsReview, self::Matched, self::PartiallyApproved,
                self::OnHold, self::DuplicateSuspect, self::ExtractionFailed,
            ),
            'processing' => $values(
                self::Uploaded, self::Queued, self::Extracting, self::Extracted, self::Matching,
            ),
            'done' => $values(self::Posted, self::Rejected),
        ];
    }

    /**
     * Manual transitions allowed through Invoice::transitionTo().
     *
     *   uploaded -> queued -> extracting -> (extracted | extraction_failed)
     *   extracted -> matching
     *   extraction_failed -> queued (retry)
     *
     * From matching onwards the status is derived from the lines
     * (see fromLineStatuses()) and InvoiceLineObserver is its single writer.
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Uploaded         => [self::Queued, self::DuplicateSuspect],
            self::Queued           => [self::Extracting],
            self::Extracting       => [self::Extracted, self::ExtractionFailed],
            self::Extracted        => [self::Matching, self::DuplicateSuspect],
            self::ExtractionFailed => [self::Queued],
            self::DuplicateSuspect => [self::Queued, self::Rejected],
            default                => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Statuses that are written only by InvoiceLineObserver (CLAUDE.md rule 3). */
    public function isLineDerived(): bool
    {
        return in_array($this, [
            self::NeedsReview,
            self::Matched,
            self::OnHold,
            self::PartiallyApproved,
            self::Posted,
        ], true);
    }

    /**
     * The invoice status implied by the line statuses, or null when there is
     * nothing to derive (e.g. still pre-matching).
     *
     * Rules (Session 11 Part A):
     *   every undecided line approved or rejected          -> posted
     *   some approved, others still undecided              -> partially_approved
     *   any unresolved exception                           -> needs_review
     *   every undecided line held                          -> on_hold
     *   every undecided line matched                       -> matched
     *   any line still pending                             -> leave unchanged
     *
     * @param  Collection<int, LineStatus>  $lines
     */
    public static function fromLineStatuses(Collection $lines, self $current): ?self
    {
        if ($lines->isEmpty()) {
            return $current === self::Matching || $current->isLineDerived()
                ? self::NeedsReview
                : null;
        }

        if ($lines->contains(LineStatus::Pending)) {
            return null;
        }

        $decided   = $lines->filter(fn (LineStatus $s) => $s->isDecided());
        $undecided = $lines->reject(fn (LineStatus $s) => $s->isDecided());

        return match (true) {
            $undecided->isEmpty()                                              => self::Posted,
            $decided->contains(LineStatus::Approved)                           => self::PartiallyApproved,
            $undecided->contains(fn (LineStatus $s) => $s->isException())      => self::NeedsReview,
            $undecided->every(fn (LineStatus $s) => $s->isHeld())              => self::OnHold,
            $undecided->every(fn (LineStatus $s) => $s === LineStatus::Matched) => self::Matched,
            default                                                            => self::NeedsReview,
        };
    }

    /**
     * 4-step pipeline progress: Upload → Extract → Match → Review
     * Returns 0–3 indicating which step is current/completed.
     */
    public function pipelineStep(): int
    {
        return match ($this) {
            self::Uploaded, self::Queued, self::DuplicateSuspect       => 0,
            self::Extracting, self::Extracted, self::ExtractionFailed  => 1,
            self::Matching, self::NeedsReview, self::Matched           => 2,
            self::OnHold, self::PartiallyApproved,
            self::Rejected, self::Posted                               => 3,
        };
    }

    public function isStepCompleted(int $step): bool
    {
        return $this->pipelineStep() > $step;
    }

    public function label(): string
    {
        return match ($this) {
            self::Uploaded          => 'Uploaded',
            self::Queued            => 'Queued',
            self::Extracting        => 'Extracting',
            self::Extracted         => 'Extracted',
            self::ExtractionFailed  => 'Extraction Failed',
            self::Matching          => 'Matching',
            self::NeedsReview       => 'Needs Review',
            self::Matched           => 'Matched',
            self::DuplicateSuspect  => 'Duplicate Suspect',
            self::OnHold            => 'On Hold',
            self::PartiallyApproved => 'Partially Approved',
            self::Rejected          => 'Rejected',
            self::Posted            => 'Posted',
        };
    }
}
