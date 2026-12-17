<?php

namespace App\Support;

use App\Models\State;
use Illuminate\Validation\Rule;

class IndianGstHelper
{
    /**
     * Extract the 2-digit GST state code from a valid 15-character GSTIN when it maps to an active state.
     */
    public static function inferStateCodeFromGstin(?string $gstin): ?string
    {
        $normalized = strtoupper(trim((string) $gstin));
        if (! preg_match('/\A([0-9]{2})[A-Z0-9]{13}\z/', $normalized, $matches)) {
            return null;
        }

        $code = $matches[1];

        return State::on('central')
            ->where('code', $code)
            ->where('is_active', true)
            ->exists()
            ? $code
            : null;
    }

    /**
     * Determine default GST supply type from company and counterparty state codes.
     */
    public static function resolveSupplyType(?string $companyStateCode, ?string $partyStateCode): string
    {
        $company = trim((string) $companyStateCode);
        $party = trim((string) $partyStateCode);

        if ($party === '96') {
            return 'export';
        }

        if ($company !== '' && $party !== '' && $company !== $party) {
            return 'inter_state';
        }

        return 'intra_state';
    }

    /**
     * Resolve authoritative state_code and state_name pair from the central states master.
     *
     * @return array{state_code: ?string, state_name: ?string}
     */
    public static function resolveStatePair(?string $stateCode): array
    {
        $code = trim((string) $stateCode);
        if ($code === '') {
            return ['state_code' => null, 'state_name' => null];
        }

        $state = State::on('central')
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (! $state) {
            return ['state_code' => null, 'state_name' => null];
        }

        return [
            'state_code' => $state->code,
            'state_name' => $state->name,
        ];
    }

    /**
     * Format a state code and name for display (e.g. "24 - Gujarat").
     */
    public static function formatStateLabel(?string $stateCode, ?string $stateName): ?string
    {
        if (filled($stateCode) && filled($stateName)) {
            return "{$stateCode} - {$stateName}";
        }

        return filled($stateName) ? $stateName : (filled($stateCode) ? $stateCode : null);
    }

    /**
     * Shared validation rules for selecting an active state from the central states table.
     *
     * @return list<mixed>
     */
    public static function stateCodeRules(): array
    {
        return [
            'nullable',
            'string',
            'max:10',
            Rule::exists('central.states', 'code')->where('is_active', true),
        ];
    }

    /**
     * Shared validation rules for HSN / SAC codes on catalog items.
     *
     * @return list<mixed>
     */
    public static function hsnCodeRules(): array
    {
        return [
            'nullable',
            'string',
            'max:20',
            'regex:/\A[A-Za-z0-9]{4,12}\z/',
        ];
    }

    /**
     * Shared validation rules for an optional default tax group on catalog items.
     *
     * @return list<mixed>
     */
    public static function defaultTaxGroupRules(): array
    {
        return [
            'nullable',
            'integer',
            Rule::exists('tenant.tax_groups', 'id')
                ->whereNull('deleted_at')
                ->where('is_active', true),
        ];
    }
}
