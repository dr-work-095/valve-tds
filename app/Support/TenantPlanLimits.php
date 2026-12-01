<?php

namespace App\Support;

use App\Models\Tenant;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class TenantPlanLimits
{
    private const LIMIT_FIELDS = [
        'active_users' => 'active_users_limit',
        'active_valve_models' => 'active_valve_models_limit',
        'monthly_pdfs' => 'monthly_pdfs_limit',
    ];

    public function assertCanAddActiveUser(Tenant $tenant): void
    {
        $activeUserCount = $tenant->users()->where('is_active', true)->count();

        $this->assertWithinLimit($tenant, 'active_users', $activeUserCount);
    }

    public function assertWithinLimit(Tenant $tenant, string $resource, int $currentCount): void
    {
        $limit = $this->limit($tenant, $resource);

        if ($limit !== null && $currentCount >= $limit) {
            $planName = $tenant->subscription?->plan_name ?? 'current';

            throw ValidationException::withMessages([
                $resource => "The {$planName} plan allows a maximum of {$limit} {$resource}.",
            ]);
        }
    }

    public function limit(Tenant $tenant, string $resource): ?int
    {
        if (! isset(self::LIMIT_FIELDS[$resource])) {
            throw new InvalidArgumentException("Unsupported tenant limit: {$resource}");
        }

        $override = $this->override($tenant, $resource);

        if ($override !== null) {
            return $override;
        }

        $subscription = $tenant->subscription;
        $planLimit = $subscription?->{self::LIMIT_FIELDS[$resource]};

        return $planLimit === null ? null : max(0, (int) $planLimit);
    }

    public function override(Tenant $tenant, string $resource): ?int
    {
        if (! isset(self::LIMIT_FIELDS[$resource])) {
            throw new InvalidArgumentException("Unsupported tenant limit: {$resource}");
        }

        $internalLimits = $tenant->getInternal('limits');
        $limits = is_array($internalLimits)
            ? $internalLimits
            : (array) data_get($tenant->data ?? [], 'limits', []);
        $value = data_get($limits, $resource);

        return $value === null || $value === '' ? null : max(0, (int) $value);
    }

    public function setLimits(Tenant $tenant, array $limits): void
    {
        $data = (array) ($tenant->data ?? []);
        $normalize = static function (mixed $value): ?int {
            if ($value === null || $value === '') {
                return null;
            }

            return max(0, (int) $value);
        };
        $data['limits'] = [
            'active_users' => $normalize($limits['active_users_limit'] ?? null),
            'active_valve_models' => $normalize($limits['active_valve_models_limit'] ?? null),
            'monthly_pdfs' => $normalize($limits['monthly_pdfs_limit'] ?? null),
        ];
        $tenant->data = $data;
        $tenant->setInternal('limits', $data['limits']);
        $tenant->save();
    }
}
