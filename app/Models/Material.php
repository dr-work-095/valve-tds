<?php

namespace App\Models;

use App\Enums\Unit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Material extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'code',
        'name',
        'category',
        'unit',
        'hsn_code',
        'default_tax_group_id',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'unit' => Unit::class,
            'is_active' => 'boolean',
        ];
    }

    public function defaultTaxGroup(): BelongsTo
    {
        return $this->belongsTo(TaxGroup::class, 'default_tax_group_id');
    }
}
