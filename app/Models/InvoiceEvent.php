<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceEvent extends Model
{
    use BelongsToCompany;
    use HasFactory;

    /**
     * Append-only audit log — no updated_at per CLAUDE.md rule 7.
     * Every invoice state transition MUST create one of these records.
     * Records are immutable once inserted.
     */
    public $timestamps = false;
    const UPDATED_AT = null;

    protected $fillable = [
        'invoice_id',
        'actor_id',    // nullable — null for system-generated events (AI job, automation)
        'event_type',
        'from_status',
        'to_status',
        'metadata',
        'created_at',
    ];

    protected $casts = [
        'metadata'   => 'array',
        'created_at' => 'datetime',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * The human actor who triggered this transition.
     * Null for system-automated transitions (e.g. AI extraction job completing).
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
