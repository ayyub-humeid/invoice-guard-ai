<?php

namespace App\Enums;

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

    // ── Approval pipeline ──
    case PendingApproval  = 'pending_approval';
    case Approved         = 'approved';
    case PartiallyApproved = 'partially_approved';
    case Rejected         = 'rejected';

    // ── Final ──
    case Posted           = 'posted';

    /**
     * Map of each status to its valid next statuses.
     *
     * uploaded -> queued -> extracting -> (extracted | extraction_failed)
     * extracted -> matching -> (needs_review | matched)
     * matched -> [price validation] -> (pending_approval | needs_review)
     * needs_review -> [price validation / human fix] -> (matched | pending_approval | rejected)
     * pending_approval -> (approved | partially_approved | rejected)
     * approved | partially_approved -> posted
     * extraction_failed -> queued  (retry)
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Uploaded         => [self::Queued, self::DuplicateSuspect],
            self::Queued           => [self::Extracting],
            self::Extracting       => [self::Extracted, self::ExtractionFailed],
            self::Extracted        => [self::Matching],
            self::ExtractionFailed => [self::Queued],              // retry
            self::Matching         => [self::NeedsReview, self::Matched],
            // Price validation (Session 9) runs out of matched/needs_review and
            // routes to pending_approval (clean) or needs_review (variance found).
            self::NeedsReview      => [self::Matched, self::PendingApproval, self::Rejected],
            self::Matched          => [self::PendingApproval, self::NeedsReview],
            self::DuplicateSuspect => [self::Queued, self::Rejected],
            self::PendingApproval  => [self::Approved, self::PartiallyApproved, self::Rejected],
            self::Approved         => [self::Posted],
            self::PartiallyApproved => [self::Posted],
            self::Rejected         => [],
            self::Posted           => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    /** Terminal statuses accept no further transitions. */
    public function isTerminal(): bool
    {
        return empty($this->allowedTransitions());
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
            self::PendingApproval, self::Approved, self::PartiallyApproved,
            self::Rejected, self::Posted                               => 3,
        };
    }

    /**
     * Whether this step is "completed" (past it, not currently on it).
     */
    public function isStepCompleted(int $step): bool
    {
        return $this->pipelineStep() > $step;
    }

    public function label(): string
    {
        return match ($this) {
            self::Uploaded         => 'Uploaded',
            self::Queued           => 'Queued',
            self::Extracting       => 'Extracting',
            self::Extracted        => 'Extracted',
            self::ExtractionFailed => 'Extraction Failed',
            self::Matching         => 'Matching',
            self::NeedsReview      => 'Needs Review',
            self::Matched          => 'Matched',
            self::DuplicateSuspect => 'Duplicate Suspect',
            self::PendingApproval  => 'Pending Approval',
            self::Approved         => 'Approved',
            self::PartiallyApproved => 'Partially Approved',
            self::Rejected         => 'Rejected',
            self::Posted           => 'Posted',
        };
    }
}
