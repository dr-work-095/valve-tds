<?php
namespace App\Http\Requests\Tenant;
use Illuminate\Foundation\Http\FormRequest;
class StorePurchaseReceiptRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'received_date'=>['required','date'],
            'supplier_challan_number'=>['nullable','string','max:100'],
            'notes'=>['nullable','string','max:2000'],
            'lines'=>['required','array'],
            'lines.*.item_id'=>['required','integer'],
            'lines.*.accepted'=>['nullable','numeric','min:0'],
            'lines.*.rejected'=>['nullable','numeric','min:0'],
        ];
    }
}
