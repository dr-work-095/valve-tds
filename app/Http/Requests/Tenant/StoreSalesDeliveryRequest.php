<?php
namespace App\Http\Requests\Tenant;
use Illuminate\Foundation\Http\FormRequest;
class StoreSalesDeliveryRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            'delivery_date'=>['required','date'],
            'challan_number'=>['nullable','string','max:100'],
            'transporter'=>['nullable','string','max:150'],
            'notes'=>['nullable','string','max:2000'],
            'lines'=>['required','array'],
            'lines.*.item_id'=>['required','integer'],
            'lines.*.quantity'=>['nullable','numeric','min:0'],
        ];
    }
    public function messages(): array { return ['lines.required'=>'Enter quantity sent for at least one item.']; }
}
