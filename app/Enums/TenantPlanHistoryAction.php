<?php

namespace App\Enums;

enum TenantPlanHistoryAction: string
{
    case Assigned = 'assigned';
    case Changed = 'changed';
    case LegacyImport = 'legacy_import';
}
