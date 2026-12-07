<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

class SalesOrderNumberGenerator
{
    public function next(int $year): string
    {
        DB::connection('tenant')->table('sales_order_sequences')->insertOrIgnore([
            'year' => $year,
            'last_number' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $sequence = DB::connection('tenant')->table('sales_order_sequences')
            ->where('year', $year)
            ->lockForUpdate()
            ->first();
        $number = ((int) $sequence->last_number) + 1;

        DB::connection('tenant')->table('sales_order_sequences')
            ->where('year', $year)
            ->update(['last_number' => $number, 'updated_at' => now()]);

        return 'SO-'.$year.'-'.str_pad((string) $number, 4, '0', STR_PAD_LEFT);
    }
}
