<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'code',
    'name',
    'description',
    'amount',
    'currency',
    'interval_unit',
    'interval_count',
    'is_trial',
    'active_users_limit',
    'active_valve_models_limit',
    'monthly_pdfs_limit',
    'is_active',
    'sort_order',
])]
class Plan extends Model
{
    protected $connection = 'central';

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'interval_count' => 'integer',
            'is_trial' => 'boolean',
            'active_users_limit' => 'integer',
            'active_valve_models_limit' => 'integer',
            'monthly_pdfs_limit' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function tenantSubscriptions(): HasMany
    {
        return $this->hasMany(TenantSubscription::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(TenantPlanHistory::class);
    }

    public function intervalLabel(): string
    {
        $unit = $this->interval_unit;

        return $this->interval_count.' '.($this->interval_count === 1 ? $unit : $unit.'s');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithUniqueCode(array $attributes): Plan
    {
        $base = substr(Str::slug((string) ($attributes['name'] ?? '')), 0, 90);
        $base = $base === '' ? 'plan' : $base;
        $candidate = $base;
        $suffix = 2;

        while (true) {
            try {
                return DB::connection('central')->transaction(function () use ($attributes, $candidate): Plan {
                    return static::on('central')->create([
                        ...$attributes,
                        'code' => $candidate,
                    ]);
                });
            } catch (UniqueConstraintViolationException $exception) {
                $isCodeCollision = in_array('code', $exception->columns, true)
                    || in_array('plans.code', $exception->columns, true)
                    || str_contains(strtolower((string) $exception->index), 'code')
                    || str_contains(strtolower($exception->getMessage()), 'plans.code')
                    || str_contains(strtolower($exception->getMessage()), 'plans_code_unique');

                if (! $isCodeCollision) {
                    throw $exception;
                }

                $candidate = $base.'-'.$suffix;
                $suffix++;
            }
        }
    }
}
