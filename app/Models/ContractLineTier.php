<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractLineTier extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'contract_line_id',
        'min_qty',
        'agreed_price',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(ContractLine::class, 'contract_line_id');
    }
}
