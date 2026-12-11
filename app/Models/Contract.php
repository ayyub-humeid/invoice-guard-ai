<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'contract_number',
        'valid_from',
        'valid_to',
        'currency',
        'status',
        'notes',
    ];

    protected $casts = [
        'valid_from' => 'date:Y-m-d',
        'valid_to'   => 'date:Y-m-d',
    ];

    /** Contracts that can set a price on this date: marked active and inside their validity. */
    public function scopeActiveOn(Builder $query, string $date): void
    {
        $query->where('status', 'active')
            ->where('valid_from', '<=', $date)
            ->where(fn (Builder $q) => $q->whereNull('valid_to')->orWhere('valid_to', '>=', $date));
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContractLine::class);
    }
}
