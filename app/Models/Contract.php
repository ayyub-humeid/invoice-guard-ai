<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contract extends Model
{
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

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function lines(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ContractLine::class);
    }
}
