<?php

namespace App\Models;

use App\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorItemAlias extends Model
{
    use BelongsToCompany;
    use HasFactory;

    protected $fillable = [
        'vendor_id',
        'raw_text',
        'item_id',
        'confidence',
    ];

    protected $casts = [
        'confidence' => 'decimal:4',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }
}
