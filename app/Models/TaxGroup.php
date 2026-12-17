<?php

namespace App\Models;

use App\Enums\TaxComponentScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class TaxGroup extends Model
{
    use SoftDeletes;

    protected $connection = 'tenant';

    protected $fillable = [
        'name',
        'code',
        'description',
        'total_rate',
        'is_default',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'total_rate' => 'decimal:2',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function components(): HasMany
    {
        return $this->hasMany(TaxGroupComponent::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('total_rate')->orderBy('name');
    }

    /**
     * Summarize component rates for a given supply type.
     */
    public function effectiveRateForSupplyType(string $supplyType): float
    {
        if ($supplyType === 'export') {
            return 0.0;
        }

        return round((float) $this->components
            ->filter(fn (TaxGroupComponent $component): bool => $component->appliesToSupplyType($supplyType))
            ->sum('rate'), 2);
    }

    /**
     * Format a human-readable summary of components for a supply scope.
     */
    public function formatComponentsSummary(string $supplyType): string
    {
        return $this->components
            ->filter(fn (TaxGroupComponent $component): bool => $component->appliesToSupplyType($supplyType))
            ->map(function (TaxGroupComponent $component): string {
                $rate = rtrim(rtrim(number_format((float) $component->rate, 2, '.', ''), '0'), '.');

                return "{$component->name} {$rate}%";
            })
            ->implode(' + ');
    }

    /**
     * Compute effective intra-state and inter-state rates from a component attribute list.
     *
     * @param  array<int, array<string, mixed>>  $components
     * @return array{intra: float, inter: float, has_intra: bool, has_inter: bool, total: float}
     */
    public static function summarizeComponentRates(array $components): array
    {
        $intra = 0.0;
        $inter = 0.0;
        $hasIntra = false;
        $hasInter = false;

        foreach ($components as $component) {
            $rate = (float) ($component['rate'] ?? 0);
            $scope = (string) ($component['scope'] ?? TaxComponentScope::All->value);

            if ($scope === TaxComponentScope::IntraState->value) {
                $intra += $rate;
                $hasIntra = true;
            } elseif ($scope === TaxComponentScope::InterState->value) {
                $inter += $rate;
                $hasInter = true;
            } else {
                $intra += $rate;
                $inter += $rate;
            }
        }

        $intra = round($intra, 2);
        $inter = round($inter, 2);

        return [
            'intra' => $intra,
            'inter' => $inter,
            'has_intra' => $hasIntra,
            'has_inter' => $hasInter,
            'total' => round(max($intra, $inter), 2),
        ];
    }
}
