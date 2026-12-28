<?php

namespace App\Models;

use App\Enums\AdminRole;
use Database\Factories\TenantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Stancl\Tenancy\Contracts\TenantWithDatabase;
use Stancl\Tenancy\Database\Concerns\HasDatabase;
use Stancl\Tenancy\Database\Models\Tenant as BaseTenant;

class Tenant extends BaseTenant implements TenantWithDatabase
{
    public const PROVISIONING_STATUSES = ['pending', 'provisioning', 'ready', 'failed'];

    use HasDatabase;

    /** @use HasFactory<TenantFactory> */
    use HasFactory;

    protected $connection = 'central';

    protected $primaryKey = 'id';

    public $incrementing = true;

    protected $keyType = 'int';

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant): void {
            if (! is_string($tenant->tenant_uid) || $tenant->tenant_uid === '') {
                $tenant->tenant_uid = static::generateTenantUid($tenant->company_name);
            }
        });
    }

    public static function getCustomColumns(): array
    {
        return [
            'id',
            'created_by_admin_id',
            'tenant_uid',
            'company_name',
            'admin_notes',
            'created_at',
            'updated_at',
            'data',
        ];
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'tenant_id', 'tenant_uid');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id')->withTrashed();
    }

    public function scopeVisibleToAdmin(Builder $query, Admin $admin): Builder
    {
        if ($admin->role === AdminRole::Sales) {
            $query->where('created_by_admin_id', $admin->getKey());
        }

        return $query;
    }

    public function planHistories(): HasMany
    {
        return $this->hasMany(TenantPlanHistory::class)->orderByDesc('effective_from')->orderByDesc('id');
    }

    public function subscription(): HasOne
    {
        return $this->hasOne(TenantSubscription::class);
    }

    public function getTenantKeyName(): string
    {
        return 'tenant_uid';
    }

    public function getIncrementing()
    {
        return true;
    }

    public function getKeyType()
    {
        return 'int';
    }

    public static function generateTenantUid(string $companyName): string
    {
        $slug = preg_replace('/[^a-z0-9]/', '', Str::lower($companyName)) ?? '';
        $base = 'tenant_'.($slug !== '' ? $slug : 'company');
        $tenantUid = $base;
        $counter = 2;

        while (static::on('central')->where('tenant_uid', $tenantUid)->exists()) {
            $tenantUid = $base.$counter;
            $counter++;
        }

        return substr($tenantUid, 0, 64);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public static function createWithUniqueUid(array $attributes): Tenant
    {
        $slug = preg_replace('/[^a-z0-9]/', '', Str::lower((string) ($attributes['company_name'] ?? ''))) ?? '';
        $base = 'tenant_'.($slug !== '' ? $slug : 'company');
        $candidate = substr($base, 0, 64);
        $suffix = 2;

        while (true) {
            try {
                return DB::connection('central')->transaction(function () use ($attributes, $candidate): Tenant {
                    return static::on('central')->create([
                        ...$attributes,
                        'tenant_uid' => $candidate,
                    ]);
                });
            } catch (UniqueConstraintViolationException $exception) {
                $isTenantUidCollision = in_array('tenant_uid', $exception->columns, true)
                    || in_array('tenants.tenant_uid', $exception->columns, true)
                    || str_contains(strtolower((string) $exception->index), 'tenant_uid')
                    || str_contains(strtolower($exception->getMessage()), 'tenants.tenant_uid');

                if (! $isTenantUidCollision) {
                    throw $exception;
                }

                $candidate = substr($base.$suffix, 0, 64);
                $suffix++;
            }
        }
    }

    public function provisioningStatus(): string
    {
        return (string) ($this->getInternal('provisioning_status') ?? 'pending');
    }

    public function provisioningError(): ?string
    {
        $error = $this->getInternal('provisioning_error');

        return is_string($error) ? $error : null;
    }
}
