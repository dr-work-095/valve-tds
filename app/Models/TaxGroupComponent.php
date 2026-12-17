<?php

namespace App\Models;

use App\Enums\TaxComponentScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TaxGroupComponent extends Model
{
    protected $connection = 'tenant';

    protected $fillable = [
        'tax_group_id',
        'name',
        'code',
        'rate',
        'scope',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'rate' => 'decimal:2',
            'scope' => TaxComponentScope::class,
            'sort_order' => 'integer',
        ];
    }

    public function taxGroup(): BelongsTo
    {
        return $this->belongsTo(TaxGroup::class);
    }

    public function appliesToSupplyType(string $supplyType): bool
    {
        if ($supplyType === 'export') {
            return false;
        }

        $scopeValue = $this->scope instanceof TaxComponentScope ? $this->scope->value : (string) $this->scope;

        return $scopeValue === TaxComponentScope::All->value || $scopeValue === $supplyType;
    }
}
