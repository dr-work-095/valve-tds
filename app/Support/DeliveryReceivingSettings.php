<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class DeliveryReceivingSettings
{
    /** @return array{allow_over_delivery: bool, over_delivery_limit_percent: float} */
    public static function get(): array
    {
        try {
            $row = DB::connection('tenant')->table('company_settings')->where('id',1)->first(['allow_over_delivery','over_delivery_limit_percent']);
        } catch (\Throwable) { $row = null; }
        if (!$row) return ['allow_over_delivery'=>false,'over_delivery_limit_percent'=>0.0];
        return ['allow_over_delivery'=>(bool)$row->allow_over_delivery,'over_delivery_limit_percent'=>floatval($row->over_delivery_limit_percent ?? 0)];
    }
}
