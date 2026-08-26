<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ContractLine extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'item_id',
        'free_goods_rule',
        'notes',
    ];

    protected $casts = [
        'free_goods_rule' => 'array',
    ];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function tiers(): HasMany
    {
        return $this->hasMany(ContractLineTier::class);
    }
}
