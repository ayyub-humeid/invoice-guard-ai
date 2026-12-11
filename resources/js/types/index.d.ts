export type UserRole = 'super_admin' | 'admin' | 'finance' | 'procurement' | 'warehouse';

export interface Employee {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    deactivated_at: string | null;
}

export interface User {
    id: number;
    name: string;
    email: string;
    role: UserRole;
    two_factor_confirmed_at: string | null;
    has_password: boolean;
}

export interface Vendor {
    id: number;
    name: string;
    tax_number: string | null;
    contact_email: string | null;
    contact_phone: string | null;
    created_at: string;
    updated_at: string;
}

export interface Item {
    id: number;
    name: string;
    sku: string | null;
    base_uom: string;
    uom_conversions: Record<string, number> | null;
    stock_uom: string | null;
    created_at: string;
    updated_at: string;
}

// ── Invoice types ──

export type InvoiceStatus =
    | 'uploaded'
    | 'queued'
    | 'extracting'
    | 'extracted'
    | 'extraction_failed'
    | 'matching'
    | 'needs_review'
    | 'matched'
    | 'duplicate_suspect'
    | 'pending_approval'
    | 'approved'
    | 'partially_approved'
    | 'on_hold'
    | 'rejected'
    | 'posted';

export type LineStatus =
    | 'pending'
    | 'matched'
    | 'review_needed'
    | 'price_mismatch'
    | 'no_contract'
    | 'uom_mismatch'
    | 'not_found'
    | 'approved'
    | 'rejected'
    | 'held'
    | 'disputed';

export type ReceivingStatus = 'not_received' | 'partial' | 'complete' | 'over';

export interface LineEvidence {
    contract_id: number;
    contract_number: string | null;
    valid_from: string;
    valid_to: string | null;
    tier_min_qty: number | null;
    tier_agreed_price: number | null;
    tier_uom: string;
    uom_factor: number | null;
    uom_from: string;
    uom_to: string | null;
    match_method: string | null;
    confidence: number;
}

export interface ReceivingLine {
    id: number;
    raw_item_text: string;
    item_name: string | null;
    uom: string;
    base_uom: string | null;
    conversions: Record<string, number> | null;
    stock_uom: string | null;
    /** Base units in one invoiced unit; null without a conversion. */
    factor: number | null;
    invoiced_qty: number;
    invoiced_base: number | null;
    received_base: number;
    receiving_status: ReceivingStatus;
    blocked: 'unresolved' | 'status' | 'no_conversion' | null;
}

export interface ReviewLine extends InvoiceLine {
    evidence: LineEvidence | null;
    receiving_status: ReceivingStatus;
    /** Held before its item was confirmed: it must be confirmed before approval. */
    needs_confirmation: boolean;
    /** Sizes the reviewer can pick for the billed unit; empty when there is no choice. */
    unit_choices: { key: string; factor: number }[];
}

export type BatchStatus = 'open' | 'under_review' | 'closed' | 'archived';

export interface Batch {
    id: number;
    name: string;
    description: string | null;
    notes: string | null;
    vendor_id: number | null;
    vendor?: Vendor | null;
    status: BatchStatus;
    created_by: number;
    creator?: User | null;
    archived_at: string | null;
    created_at: string;
    updated_at: string;
    invoices_count?: number;
    action_count?: number;
}

export interface BatchMetrics {
    invoice_count: number;
    flagged_count: number;
    approved_count: number;
    total_overcharge: number;
    total_amount: number;
    progress: number;
}

export interface Invoice {
    id: number;
    vendor_id: number | null;
    vendor?: Vendor | null;
    batch_id: number | null;
    batch?: Batch | null;
    flagged_lines_count?: number;
    invoice_number: string | null;
    invoice_date: string | null;
    currency: string;
    total_amount: number;
    total_variance: number;
    file_path: string;
    file_hash: string;
    original_filename: string | null;
    duplicate_of: number | null;
    status: InvoiceStatus;
    raw_ai_response: Record<string, unknown> | null;
    lines?: InvoiceLine[];
    events?: InvoiceEvent[];
    created_at: string;
    updated_at: string;
}

export interface InvoiceLine {
    id: number;
    invoice_id: number;
    item_id: number | null;
    item?: Item | null;
    raw_item_text: string;
    quantity: number;
    uom: string;
    billed_price: number;
    line_total: number;
    status: string;
    mismatch_reason: string | null;
    /** Contract price this line was compared against (minor units, per price_uom), null when none resolved. */
    resolved_price: number | null;
    /** Unit of resolved_price; null = the item's base unit. */
    price_uom: string | null;
    expected_price: number | null;
    /** Whole line: (billed - contract) per billed unit x quantity. > 0 overcharge, < 0 undercharge. */
    variance_amount: number | null;
    confidence: number;
    created_at: string;
    updated_at: string;
}

export interface InvoiceEvent {
    id: number;
    invoice_id: number;
    actor_id: number | null;
    event_type: string;
    from_status: string | null;
    to_status: string | null;
    metadata: Record<string, unknown> | null;
    created_at: string;
}

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    from: number | null;
    to: number | null;
    links: PaginationLink[];
}

export interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

export interface FlashMessages {
    success?: string;
    error?: string;
}

export type PageProps<T extends Record<string, unknown> = Record<string, unknown>> = T & {
    auth: {
        user: User;
        can: { write: boolean; manageCatalog: boolean };
        viewing: { id: number; name: string } | null;
    };
    flash: FlashMessages;
    translations: Record<string, any>;
    locale: string;
};

// ── Review Center ──
export type DecisionEventType = 'line_approved' | 'line_rejected' | 'line_held';

/** One human decision on an invoice line, as listed in the Review Center history. */
export interface DecisionEvent {
    id: number;
    event_type: DecisionEventType;
    created_at: string;
    reason: string | null;
    invoice_id: number;
    invoice_number: string | null;
    original_filename: string | null;
    vendor_name: string | null;
    actor_name: string | null;
    item_name: string | null;
    raw_item_text: string | null;
}
