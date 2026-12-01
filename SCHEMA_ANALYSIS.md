# Database Schema Analysis

> Generated from migration files in `database/migrations/` as of October 2026.
> This document strictly reflects the schema defined in the migration history without extrapolations.

---

## 1. Table-by-Table Schema Specification

### 1.1 `vendors`
- **Migration**: `database/migrations/2026_08_25_120001_create_vendors_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Unique primary identifier for the vendor. |
| `name` | `varchar(255)` | No | *None* | Business/legal name of the vendor supplier. |
| `tax_number` | `varchar(255)` | Yes | `NULL` | Unique tax/VAT registration number. |
| `contact_email` | `varchar(255)` | Yes | `NULL` | Primary contact email address. |
| `contact_phone` | `varchar(30)` | Yes | `NULL` | Primary contact telephone number. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**: None
- **Unique Constraints**:
  - `vendors_tax_number_unique`: `UNIQUE (tax_number)`
- **Indexes**:
  - Primary key index on `id`

#### Relationships
- **`contracts`** (`1:N`): One vendor has many contracts (`contracts.vendor_id` $\rightarrow$ `vendors.id`).
- **`vendor_item_aliases`** (`1:N`): One vendor has many raw item description aliases (`vendor_item_aliases.vendor_id` $\rightarrow$ `vendors.id`).
- **`invoices`** (`1:N`): One vendor has many invoices (`invoices.vendor_id` $\rightarrow$ `vendors.id`).
- **`items`** (`N:M`): Many-to-many relationship via `contracts` $\rightarrow$ `contract_lines` and via `vendor_item_aliases`.

---

### 1.2 `items`
- **Migrations**:
  - `database/migrations/2026_08_25_120002_create_items_table.php`
  - `database/migrations/2026_08_29_000001_add_items_embedding_index.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Unique primary identifier for the catalog item. |
| `name` | `varchar(255)` | No | *None* | Standard catalog item name/description. |
| `sku` | `varchar(255)` | Yes | `NULL` | Unique Stock Keeping Unit code. |
| `base_uom` | `varchar(20)` | No | *None* | Standard base unit of measure (e.g. piece, kg, litre). |
| `uom_conversions` | `json` | Yes | `NULL` | Map of alternative units to base UOM multiplier (e.g. `{"carton": 24}`). |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |
| `embedding` | `vector(1536)` | Yes | `NULL` | 1536-dimensional text embedding for semantic nearest-neighbor matching. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**: None
- **Unique Constraints**:
  - `items_sku_unique`: `UNIQUE (sku)`
- **Specialized Indexes**:
  - `items_name_trgm_idx`: `GIN` index on `name` using `gin_trgm_ops` for `pg_trgm` fuzzy text search.
  - `items_embedding_hnsw_idx`: `HNSW` index on `embedding` using `vector_cosine_ops` for approximate nearest-neighbor search (`ANN`).

#### Relationships
- **`contract_lines`** (`1:N`): One item appears in many contract lines (`contract_lines.item_id` $\rightarrow$ `items.id`).
- **`vendor_item_aliases`** (`1:N`): One item maps to many vendor-specific aliases (`vendor_item_aliases.item_id` $\rightarrow$ `items.id`).
- **`invoice_lines`** (`1:N`): One item is referenced by many invoice lines (`invoice_lines.item_id` $\rightarrow$ `items.id`).
- **`stock_movements`** (`1:N`): One item has many ledger movements (`stock_movements.item_id` $\rightarrow$ `items.id`).
- **`goods_received`** (`1:N`): One item has many receiving log entries (`goods_received.item_id` $\rightarrow$ `items.id`).

---

### 1.3 `contracts`
- **Migration**: `database/migrations/2026_08_25_120003_create_contracts_table.php` (edited in commit `d4e392a`)

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the contract header. |
| `vendor_id` | `bigint unsigned` | No | *None* | Foreign key reference to the contracting vendor. |
| `contract_number` | `varchar(255)` | No | *None* | External or internal reference number of the agreement. |
| `valid_from` | `date` | No | *None* | Effective start date of agreed contract terms. |
| `valid_to` | `date` | Yes | `NULL` | Expiry date of the agreement (NULL denotes open-ended). |
| `currency` | `varchar(255)` | No | `'SAR'` | Currency of contract prices. |
| `status` | `varchar(255)` | No | `'active'` | Contract state (e.g. active, expired). |
| `notes` | `text` | Yes | `NULL` | Optional descriptive remarks or stipulations. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `vendor_id` $\rightarrow$ `vendors.id`, `ON DELETE CASCADE`
- **Unique Constraints**:
  - `contracts_vendor_from_unique`: `UNIQUE (vendor_id, valid_from)`
  - `contracts_vendor_number_unique`: `UNIQUE (vendor_id, contract_number)`
- **Indexes**:
  - `contracts_contract_number_index`: Index on `contract_number`

#### Relationships
- **`vendors`** (`N:1`): Belongs to one vendor (`contracts.vendor_id` $\rightarrow$ `vendors.id`).
- **`contract_lines`** (`1:N`): Has many contract line items (`contract_lines.contract_id` $\rightarrow$ `contracts.id`).

---

### 1.4 `contract_lines`
- **Migration**: `database/migrations/2026_08_25_120003_create_contracts_table.php` (edited in commit `d4e392a`)

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the contract line. |
| `contract_id` | `bigint unsigned` | No | *None* | Foreign key reference to parent contract header. |
| `item_id` | `bigint unsigned` | No | *None* | Foreign key reference to catalog item covered by line. |
| `free_goods_rule` | `json` | Yes | `NULL` | JSON rule describing bonus/free units (e.g. buy 10 get 1 free). |
| `notes` | `text` | Yes | `NULL` | Specific line-level terms or remarks. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `contract_id` $\rightarrow$ `contracts.id`, `ON DELETE CASCADE`
  - `item_id` $\rightarrow$ `items.id`, `ON DELETE CASCADE`
- **Unique Constraints**:
  - `contract_lines_contract_item_unique`: `UNIQUE (contract_id, item_id)`
- **Indexes**:
  - Foreign key indexes on `contract_id` and `item_id`

#### Relationships
- **`contracts`** (`N:1`): Belongs to one contract (`contract_lines.contract_id` $\rightarrow$ `contracts.id`).
- **`items`** (`N:1`): Belongs to one catalog item (`contract_lines.item_id` $\rightarrow$ `items.id`).
- **`contract_line_tiers`** (`1:N`): Has many volume/quantity pricing tiers (`contract_line_tiers.contract_line_id` $\rightarrow$ `contract_lines.id`).
- **Pivot semantics**: Acts as the rich pivot entity linking `contracts` and `items`.

---

### 1.5 `contract_line_tiers`
- **Migration**: `database/migrations/2026_08_25_120003_create_contracts_table.php` (edited in commit `d4e392a`)

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the price tier. |
| `contract_line_id` | `bigint unsigned` | No | *None* | Foreign key reference to parent contract line. |
| `min_qty` | `integer` | No | `0` | Minimum quantity required to qualify for this tier's price. |
| `agreed_price` | `integer` | No | *None* | Agreed price per base UOM in integer minor units (e.g. cents/halalas). |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `contract_line_id` $\rightarrow$ `contract_lines.id`, `ON DELETE CASCADE`
- **Unique Constraints**:
  - `contract_line_tiers_line_qty_unique`: `UNIQUE (contract_line_id, min_qty)`
- **Indexes**:
  - Foreign key index on `contract_line_id`

#### Relationships
- **`contract_lines`** (`N:1`): Belongs to one contract line item (`contract_line_tiers.contract_line_id` $\rightarrow$ `contract_lines.id`).

---

### 1.6 `vendor_item_aliases`
- **Migration**: `database/migrations/2026_08_25_120004_create_vendor_item_aliases_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the alias entry. |
| `vendor_id` | `bigint unsigned` | No | *None* | Foreign key reference to the vendor using this raw text. |
| `raw_text` | `text` | No | *None* | Exact verbatim item text as extracted from the vendor's invoice. |
| `item_id` | `bigint unsigned` | No | *None* | Foreign key reference to the resolved canonical catalog item. |
| `confidence` | `decimal(5,4)` | No | `'1.0000'` | Match confidence score (1.0000 indicates human confirmation). |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `vendor_id` $\rightarrow$ `vendors.id`, `ON DELETE CASCADE`
  - `item_id` $\rightarrow$ `items.id`, `ON DELETE CASCADE`
- **Unique Constraints**:
  - `vendor_item_aliases_vendor_raw_unique`: `UNIQUE (vendor_id, raw_text)`
- **Indexes**:
  - Foreign key indexes on `vendor_id` and `item_id`

#### Relationships
- **`vendors`** (`N:1`): Belongs to one vendor (`vendor_item_aliases.vendor_id` $\rightarrow$ `vendors.id`).
- **`items`** (`N:1`): Belongs to one catalog item (`vendor_item_aliases.item_id` $\rightarrow$ `items.id`).
- **Pivot semantics**: Direct mapping bridge between a vendor and an item.

---

### 1.7 `invoices`
- **Migrations**:
  - `database/migrations/2026_08_25_120005_create_invoices_table.php`
  - `database/migrations/2026_08_28_000001_update_invoices_for_upload_pipeline.php`
  - `database/migrations/2026_08_28_000002_drop_file_hash_unique_on_invoices.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the invoice. |
| `vendor_id` | `bigint unsigned` | Yes | `NULL` | Foreign key reference to vendor (nullable pending AI extraction/matching). |
| `invoice_number` | `varchar(255)` | Yes *(changed)* | `NULL` | Vendor's invoice number (nullable on initial upload). |
| `invoice_date` | `date` | Yes *(changed)* | `NULL` | Issue date printed on invoice (nullable on initial upload). |
| `currency` | `varchar(3)` | No | `'SAR'` | 3-letter currency code of invoice amounts. |
| `total_amount` | `integer` | No | `0` *(changed)* | Sum of line totals in integer minor units. |
| `total_variance` | `integer` | No | `0` | Sum of line variances in integer minor units. |
| `file_path` | `varchar(255)` | No | *None* | Storage path of original uploaded file. |
| `file_hash` | `varchar(64)` | No | *None* | SHA-256 hash of file content for duplicate tracking. |
| `original_filename` | `varchar(255)` | Yes *(added)* | `NULL` | Original client file name upon upload. |
| `duplicate_of` | `bigint unsigned` | Yes | `NULL` | Self-referencing FK pointing to prior canonical invoice if duplicated. |
| `status` | `varchar(255)` | No | `'uploaded'` *(changed)* | Denormalized invoice lifecycle status derived from lines. |
| `raw_ai_response` | `jsonb` | Yes | `NULL` | Complete structured JSON payload returned by AI vision model. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `vendor_id` $\rightarrow$ `vendors.id`, `ON DELETE SET NULL`
  - `duplicate_of` $\rightarrow$ `invoices.id`, `ON DELETE SET NULL`
- **Unique Constraints**: None *(unique constraint on `file_hash` was dropped in `2026_08_28_000002`)*
- **Indexes**:
  - `invoices_vendor_id_index`: Index on `vendor_id`
  - `invoices_status_index`: Index on `status`
  - `invoices_invoice_date_index`: Index on `invoice_date`
  - `invoices_file_hash_index`: Index on `file_hash` (added in `2026_08_28_000002`)

#### Relationships
- **`vendors`** (`N:1`): Belongs to one vendor (optional; `invoices.vendor_id` $\rightarrow$ `vendors.id`).
- **`invoices` (self)** (`N:1`): Optional self-reference pointing to canonical predecessor (`invoices.duplicate_of` $\rightarrow$ `invoices.id`).
- **`invoice_lines`** (`1:N`): Has many extracted line items (`invoice_lines.invoice_id` $\rightarrow$ `invoices.id`).
- **`invoice_events`** (`1:N`): Has many lifecycle audit events (`invoice_events.invoice_id` $\rightarrow$ `invoices.id`).
- **`goods_received`** (`1:N`): Has many goods receipt records (`goods_received.invoice_id` $\rightarrow$ `invoices.id`).

---

### 1.8 `invoice_lines`
- **Migrations**:
  - `database/migrations/2026_08_25_120006_create_invoice_lines_table.php`
  - `database/migrations/2026_08_29_000002_add_resolved_price_to_invoice_lines.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the invoice line. |
| `invoice_id` | `bigint unsigned` | No | *None* | Foreign key reference to parent invoice header. |
| `raw_item_text` | `text` | No | *None* | Verbatim item description extracted from invoice for auditability. |
| `item_id` | `bigint unsigned` | Yes | `NULL` | Foreign key reference to resolved catalog item (nullable if unmatched). |
| `quantity` | `decimal(12,4)` | No | *None* | Billed quantity on invoice line. |
| `uom` | `varchar(20)` | No | *None* | Extracted unit of measure from invoice line. |
| `billed_price` | `integer` | No | *None* | Unit price per base UOM in integer minor units. |
| `line_total` | `integer` | No | *None* | Billed line total in integer minor units (`quantity * billed_price`). |
| `status` | `varchar(255)` | No | `'pending'` | Authoritative status (`pending`, `matched`, `price_mismatch`, etc.). |
| `mismatch_reason` | `text` | Yes | `NULL` | Explanation for status discrepancy (e.g. overcharge, undercharge). |
| `expected_price` | `integer` | Yes | `NULL` | Active contract price in integer minor units. |
| `resolved_price` | `integer` | Yes *(added)* | `NULL` | Price explicitly compared against during price validation engine run. |
| `variance_amount` | `integer` | Yes | `NULL` | Monetary discrepancy in minor units (`line_total - quantity * expected_price`). |
| `confidence` | `decimal(5,4)` | No | `'1.0000'` | AI extraction confidence score for this line. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `invoice_id` $\rightarrow$ `invoices.id`, `ON DELETE CASCADE`
  - `item_id` $\rightarrow$ `items.id`, `ON DELETE SET NULL`
- **Unique Constraints**: None
- **Indexes**:
  - `invoice_lines_invoice_id_index`: Index on `invoice_id`
  - `invoice_lines_item_id_index`: Index on `item_id`
  - `invoice_lines_status_index`: Index on `status`

#### Relationships
- **`invoices`** (`N:1`): Belongs to one invoice (`invoice_lines.invoice_id` $\rightarrow$ `invoices.id`).
- **`items`** (`N:1`): Belongs to one catalog item (optional; `invoice_lines.item_id` $\rightarrow$ `items.id`).
- **`goods_received`** (`1:N`): Has many receiving records against this line (`goods_received.invoice_line_id` $\rightarrow$ `invoice_lines.id`).

---

### 1.9 `stock_movements`
- **Migration**: `database/migrations/2026_08_25_120007_create_stock_movements_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the stock movement ledger entry. |
| `item_id` | `bigint unsigned` | No | *None* | Foreign key reference to catalog item whose stock is moved. |
| `qty_delta` | `decimal(12,4)` | No | *None* | Stock quantity change (positive = inbound, negative = outbound). |
| `uom` | `varchar(20)` | No | *None* | Unit of measure for the quantity delta. |
| `source_type` | `varchar(255)` | No | *None* | Polymorphic model class name (e.g. `GoodsReceived`, `ManualAdjustment`). |
| `source_id` | `bigint unsigned` | No | *None* | Polymorphic primary key identifier of source document. |
| `unit_cost` | `integer` | No | *None* | Unit cost in integer minor units at time of movement. |
| `occurred_at` | `timestamp` | No | *None* | Business transaction timestamp when physical stock moved. |
| `created_by` | `bigint unsigned` | No | *None* | Foreign key reference to user who approved/posted the movement. |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | System insertion timestamp; immutable ledger (**NO `updated_at`**). |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `item_id` $\rightarrow$ `items.id`, `ON DELETE RESTRICT`
  - `created_by` $\rightarrow$ `users.id`, `ON DELETE RESTRICT`
- **Unique Constraints**: None
- **Indexes**:
  - `stock_movements_source_index`: Composite index on `(source_type, source_id)`
  - `stock_movements_item_id_index`: Index on `item_id`
  - `stock_movements_occurred_at_index`: Index on `occurred_at`

#### Relationships
- **`items`** (`N:1`): Belongs to one catalog item (`stock_movements.item_id` $\rightarrow$ `items.id`).
- **`users`** (`N:1`): Recorded/approved by one user (`stock_movements.created_by` $\rightarrow$ `users.id`).
- **Source Document** (`N:1` polymorphic): Polymorphic relationship to source entity via `(source_type, source_id)`.

---

### 1.10 `invoice_events`
- **Migration**: `database/migrations/2026_08_25_120008_create_invoice_events_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the audit event entry. |
| `invoice_id` | `bigint unsigned` | No | *None* | Foreign key reference to the invoice being transitioned. |
| `actor_id` | `bigint unsigned` | Yes | `NULL` | Foreign key reference to acting user (NULL for automated/AI events). |
| `event_type` | `varchar(255)` | No | *None* | Identifier of state transition event (e.g. submitted, approved). |
| `from_status` | `varchar(255)` | Yes | `NULL` | Status before transition occurred. |
| `to_status` | `varchar(255)` | Yes | `NULL` | Status resulting from transition. |
| `metadata` | `json` | Yes | `NULL` | Contextual JSON payload (e.g. confidence, error messages). |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | System creation timestamp; immutable audit log (**NO `updated_at`**). |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `invoice_id` $\rightarrow$ `invoices.id`, `ON DELETE CASCADE`
  - `actor_id` $\rightarrow$ `users.id`, `ON DELETE SET NULL`
- **Unique Constraints**: None
- **Indexes**:
  - `invoice_events_invoice_id_index`: Index on `invoice_id`
  - `invoice_events_actor_id_index`: Index on `actor_id`

#### Relationships
- **`invoices`** (`N:1`): Belongs to one invoice (`invoice_events.invoice_id` $\rightarrow$ `invoices.id`).
- **`users`** (`N:1`): Associated with optional user actor (`invoice_events.actor_id` $\rightarrow$ `users.id`).

---

### 1.11 `goods_received`
- **Migration**: `database/migrations/2026_08_25_120009_create_goods_received_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the Goods Received Note (GRN) record. |
| `invoice_id` | `bigint unsigned` | No | *None* | Foreign key reference to commercial invoice. |
| `invoice_line_id` | `bigint unsigned` | No | *None* | Foreign key reference to specific invoice line being received. |
| `item_id` | `bigint unsigned` | No | *None* | Foreign key reference to received catalog item. |
| `quantity` | `decimal(12,4)` | No | *None* | Physical quantity accepted into warehouse. |
| `uom` | `varchar(20)` | No | *None* | Unit of measure for received quantity. |
| `received_at` | `timestamp` | No | *None* | Physical warehouse receiving/inspection timestamp. |
| `received_by` | `bigint unsigned` | No | *None* | Foreign key reference to user who performed receipt inspection (NOT NULL per Rule 8). |
| `created_at` | `timestamp` | No | `CURRENT_TIMESTAMP` | System creation timestamp; immutable record (**NO `updated_at`**). |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**:
  - `invoice_id` $\rightarrow$ `invoices.id`, `ON DELETE CASCADE`
  - `invoice_line_id` $\rightarrow$ `invoice_lines.id`, `ON DELETE CASCADE`
  - `item_id` $\rightarrow$ `items.id`, `ON DELETE RESTRICT`
  - `received_by` $\rightarrow$ `users.id`, `ON DELETE RESTRICT`
- **Unique Constraints**: None
- **Indexes**:
  - `goods_received_invoice_id_index`: Index on `invoice_id`
  - `goods_received_invoice_line_id_index`: Index on `invoice_line_id`
  - `goods_received_item_id_index`: Index on `item_id`

#### Relationships
- **`invoices`** (`N:1`): Belongs to one invoice (`goods_received.invoice_id` $\rightarrow$ `invoices.id`).
- **`invoice_lines`** (`N:1`): Belongs to one invoice line (`goods_received.invoice_line_id` $\rightarrow$ `invoice_lines.id`).
- **`items`** (`N:1`): Belongs to one catalog item (`goods_received.item_id` $\rightarrow$ `items.id`).
- **`users`** (`N:1`): Inspected/received by user (`goods_received.received_by` $\rightarrow$ `users.id`).
- **`stock_movements`** (`1:N` polymorphic): Acts as source document for inventory ledger movements (`source_type = 'goods_received'`, `source_id = goods_received.id`).

---

### 1.12 `users` *(Referenced Authentication & Audit Actor Table)*
- **Migrations**:
  - `database/migrations/0001_01_01_000000_create_users_table.php`
  - `database/migrations/2026_08_25_095117_add_two_factor_columns_to_users_table.php`
  - `database/migrations/2026_08_26_121805_add_auth_features_to_users_table.php`
  - `database/migrations/2026_08_26_151042_make_password_nullable_in_users_table.php`

#### Columns
| Column Name | Database Type | Nullable | Default | One-Line Purpose |
| :--- | :--- | :--- | :--- | :--- |
| `id` | `bigint unsigned` | No | *None (auto-increment)* | Primary key identifier for the user account. |
| `name` | `varchar(255)` | No | *None* | User display/legal name. |
| `email` | `varchar(255)` | No | *None* | Primary unique email address. |
| `email_verified_at` | `timestamp` | Yes | `NULL` | Timestamp of email verification completion. |
| `password` | `varchar(255)` | Yes *(changed)* | `NULL` | Hashed password (nullable for OAuth-only users). |
| `two_factor_secret` | `text` | Yes *(added)* | `NULL` | Encrypted TOTP secret key for 2FA. |
| `two_factor_recovery_codes` | `text` | Yes *(added)* | `NULL` | Encrypted recovery codes for 2FA emergency login. |
| `two_factor_confirmed_at` | `timestamp` | Yes *(added)* | `NULL` | Timestamp when user confirmed 2FA setup. |
| `remember_token` | `varchar(100)` | Yes | `NULL` | Token for persistent session authentication. |
| `google_id` | `varchar(255)` | Yes *(added)* | `NULL` | Unique Google OAuth identifier. |
| `avatar` | `varchar(255)` | Yes *(added)* | `NULL` | Profile picture URL or storage path. |
| `created_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was created. |
| `updated_at` | `timestamp` | Yes | `NULL` | Laravel timestamp when record was last updated. |

#### Constraints & Indexes
- **Primary Key**: `id`
- **Foreign Keys**: None
- **Unique Constraints**:
  - `users_email_unique`: `UNIQUE (email)`
  - `users_google_id_unique`: `UNIQUE (google_id)`

#### Relationships
- **`stock_movements`** (`1:N`): A user creates/approves stock ledger entries (`stock_movements.created_by` $\rightarrow$ `users.id`).
- **`invoice_events`** (`1:N`): A user acts as the actor in lifecycle events (`invoice_events.actor_id` $\rightarrow$ `users.id`).
- **`goods_received`** (`1:N`): A user inspects/receives goods shipments (`goods_received.received_by` $\rightarrow$ `users.id`).

---

## 2. Summary Table of All Relationships

| From Table (Source) | To Table (Referenced) | Cardinality | FK Column | ON DELETE Behavior | Notes / Semantics |
| :--- | :--- | :---: | :--- | :--- | :--- |
| `contracts` | `vendors` | `N:1` | `vendor_id` | `CASCADE` | Contract header belongs to vendor |
| `contract_lines` | `contracts` | `N:1` | `contract_id` | `CASCADE` | Line item belongs to contract header |
| `contract_lines` | `items` | `N:1` | `item_id` | `CASCADE` | Line item belongs to catalog item |
| `contract_line_tiers` | `contract_lines` | `N:1` | `contract_line_id` | `CASCADE` | Tier pricing belongs to contract line |
| `vendor_item_aliases` | `vendors` | `N:1` | `vendor_id` | `CASCADE` | Raw alias belongs to vendor |
| `vendor_item_aliases` | `items` | `N:1` | `item_id` | `CASCADE` | Raw alias maps to catalog item |
| `invoices` | `vendors` | `N:1` | `vendor_id` | `SET NULL` | Nullable pending extraction / resolution |
| `invoices` | `invoices` | `N:1` | `duplicate_of` | `SET NULL` | Self-referencing link to canonical duplicate |
| `invoice_lines` | `invoices` | `N:1` | `invoice_id` | `CASCADE` | Line belongs to invoice |
| `invoice_lines` | `items` | `N:1` | `item_id` | `SET NULL` | Nullable if item matching fails |
| `stock_movements` | `items` | `N:1` | `item_id` | `RESTRICT` | Item ledger history cannot be orphaned |
| `stock_movements` | `users` | `N:1` | `created_by` | `RESTRICT` | Approver account deletion is blocked |
| `invoice_events` | `invoices` | `N:1` | `invoice_id` | `CASCADE` | Events deleted if parent invoice is deleted |
| `invoice_events` | `users` | `N:1` | `actor_id` | `SET NULL` | Nullable for automated system/AI actions |
| `goods_received` | `invoices` | `N:1` | `invoice_id` | `CASCADE` | Receipt note belongs to invoice |
| `goods_received` | `invoice_lines` | `N:1` | `invoice_line_id` | `CASCADE` | Receipt note belongs to specific line |
| `goods_received` | `items` | `N:1` | `item_id` | `RESTRICT` | Item deletion blocked if receipt exists |
| `goods_received` | `users` | `N:1` | `received_by` | `RESTRICT` | Required human receiver reference per Rule 8 |
| `stock_movements` | *(Polymorphic)* | `N:1` | `source_type, source_id` | *No DB constraint* | Points to `goods_received` or adjustments |

---

## 3. Analysis of Compliance & Mismatches with CLAUDE.md

| CLAUDE.md Requirement | Migration Implementation Status | Assessment / Notes |
| :--- | :--- | :--- |
| **Rule 1: No mutable stock balance / No `quantity_on_hand` column** | Compliant | No `quantity_on_hand` column exists in any migration. `stock_movements` contains only `qty_delta` and has **no `updated_at`** column. Stock is strictly derived via SQL `SUM(qty_delta)`. |
| **Rule 2: Invoice != Goods Received; stock changes only on GRN** | Compliant | `invoices`, `goods_received`, and `stock_movements` are strictly decoupled tables. `goods_received` serves as the GRN record, which then links polymorphically to `stock_movements`. |
| **Rule 3: Status lives on `invoice_lines`; invoice status is derived** | Nuanced / Partial | `invoice_lines.status` is explicitly commented as the *AUTHORITATIVE* status. However, `invoices` also contains a physical `status` column (commented as *DENORMALIZED status derived from invoice_lines*). While maintained in sync via `Invoice::syncStatusFromLines()`, it is physically stored rather than computed on-the-fly. |
| **Rule 4: Contract prices are effective-dated (`valid_from` / `valid_to`)** | Compliant | `contracts` contains `valid_from` (`date`) and `valid_to` (`date`, nullable). A composite unique constraint `(vendor_id, valid_from)` prevents identical effective dates. |
| **Rule 5: UOM conversion before price comparison** | Compliant | `items` stores `base_uom` and `uom_conversions` (JSON). `invoice_lines` stores extracted `uom` alongside `billed_price` (which is documented as normalized per base UOM). |
| **Rule 7: State transitions write to `invoice_events`** | Compliant | `invoice_events` captures `invoice_id`, `actor_id`, `event_type`, `from_status`, `to_status`, and `metadata`. It is append-only with `created_at` (`useCurrent()`) and **no `updated_at`**. |
| **Rule 8: Nothing posts to stock ledger without human approval in MVP** | Compliant | `stock_movements.created_by` is a `NOT NULL` foreign key referencing `users(id)` with `RESTRICT` on delete, requiring a human user record. |
| **Convention: Money stored as integer minor units** | Compliant | Every monetary field is typed as `integer`: `contract_line_tiers.agreed_price`, `invoices.total_amount`, `invoices.total_variance`, `invoice_lines.billed_price`, `invoice_lines.line_total`, `invoice_lines.expected_price`, `invoice_lines.resolved_price`, `invoice_lines.variance_amount`, and `stock_movements.unit_cost`. |
| **Convention: Contracts modeled as 3 tables** | Compliant | Modeled as `contracts` (header) $\rightarrow$ `contract_lines` (items) $\rightarrow$ `contract_line_tiers` (price breaks). |
| **File Hash Uniqueness vs Duplicate Workflow** | Resolved by Migration | `invoices.file_hash` was originally created with a `unique()` constraint in `2026_08_25_120005`, which prevented duplicate uploads from creating a suspect invoice record (`duplicate_of`). Migration `2026_08_28_000002` explicitly dropped the unique constraint and replaced it with a non-unique index. |
| **Async Upload Pipeline Nullability** | Resolved by Migration | Initially, `invoices.invoice_number` and `invoices.invoice_date` were `NOT NULL`. Migration `2026_08_28_000001` relaxed them to nullable to permit saving file uploads prior to background AI vision extraction. |

---

## 4. Migrations Edited After Initial Application (from Git Log)

Investigation of the Git history reveals **one migration was modified in-place after initial commit**:

### `database/migrations/2026_08_25_120003_create_contracts_table.php`
- **Initial Commit (`e19d9fe`)** — *Tue Aug 25 16:28:21 2026*:
  Originally committed creating a single flat table named `contracts` containing:
  - `id`, `vendor_id`, `item_id`, `agreed_price`, `valid_from`, `valid_to`, `qty_tier_min`, `free_goods_rule`, `timestamps`
  - Unique constraint: `['vendor_id', 'item_id', 'valid_from', 'qty_tier_min']`
- **Subsequent In-Place Edit (`d4e392a`)** — *Wed Aug 26 13:37:59 2026*:
  Commit message: *"feat(contracts): implement 3-table database schema and eloquent models"*.
  The original file `2026_08_25_120003_create_contracts_table.php` was altered directly to drop the flat structure and instead create **three** tables:
  1. `contracts`
  2. `contract_lines`
  3. `contract_line_tiers`
  Rather than generating a new migration (e.g. `2026_08_26_..._split_contracts_table.php`), the original 2026-08-25 migration file was modified in-place. Because it retained its original filename, it appears in `migrate:status` as having run in Batch `[1]`.

All other migration files in `database/migrations/` were committed once and modified only via subsequent additive migrations.

---

## 5. Ambiguities

1. **Absence of `PLAN_APP.md`**:
   The prompt instructs to read `CLAUDE.md` and `PLAN_APP.md`. While `CLAUDE.md`, `CONTRACT_PRICE_RESOLVER_LOGIC.md`, `README.md`, and `docs/session5_upload_pipeline.md` exist in the repository, no file named `PLAN_APP.md` is present in the workspace or git history.
2. **Denormalized vs Authoritative Invoice Status**:
   `CLAUDE.md` states *"Status lives on invoice_LINES. Invoice status is DERIVED from its lines."* The schema contains `status` on both `invoices` and `invoice_lines`. The migration code documents `invoices.status` as denormalized, meaning application logic must keep them synchronized.
3. **Polymorphic Foreign Keys in `stock_movements`**:
   `stock_movements` uses `source_type` (`varchar`) and `source_id` (`bigint unsigned`) to point to source documents (such as `goods_received`). Because PostgreSQL does not support polymorphic foreign keys at the engine level, referential integrity between stock movements and receiving notes relies entirely on application-level Eloquent relations.
4. **`goods_received.received_by` Human Approval (Rule 8)**:
   CLAUDE.md Rule 8 mandates that *"Nothing posts to the stock ledger without human approval in MVP"*. Both `stock_movements.created_by` and `goods_received.received_by` are `NOT NULL` with `ON DELETE RESTRICT`, strictly requiring a human user record.
5. **Raw SQL Extension Lifecycle**:
   In `2026_08_25_120002_create_items_table.php`, extensions `vector` and `pg_trgm` are created with `CREATE EXTENSION IF NOT EXISTS`, but the `down()` method only drops the `items` table, leaving extensions active upon rollback.
