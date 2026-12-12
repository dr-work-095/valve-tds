<?php
namespace App\Support;
use Illuminate\Support\Facades\DB;
class PurchaseReceiptNumberGenerator
{
    public function next(int $year): string
    {
        DB::connection('tenant')->table('purchase_receipt_sequences')->insertOrIgnore(['year'=>$year,'last_number'=>0,'created_at'=>now(),'updated_at'=>now()]);
        $seq = DB::connection('tenant')->table('purchase_receipt_sequences')->where('year',$year)->lockForUpdate()->first();
        $n = ((int)$seq->last_number)+1;
        DB::connection('tenant')->table('purchase_receipt_sequences')->where('year',$year)->update(['last_number'=>$n,'updated_at'=>now()]);
        return 'GRN-'.$year.'-'.str_pad((string)$n,4,'0',STR_PAD_LEFT);
    }
}
