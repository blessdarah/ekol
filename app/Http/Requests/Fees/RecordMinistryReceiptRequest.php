<?php

namespace App\Http\Requests\Fees;

use App\Http\Requests\SchoolRequest;
use Illuminate\Validation\Rule;

class RecordMinistryReceiptRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('manage-fees');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'invoice_id' => ['required', Rule::exists('invoices', 'id')->where('student_id', $this->route('student'))],
            'reference' => ['required', 'string', 'max:60', 'regex:/[A-Za-z0-9]/'],
            'national_matricule' => ['required', 'string', 'max:40', 'regex:/[A-Za-z0-9]/'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'scan' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reference.required' => __('Enter the payment ID printed on the receipt.'),
            'reference.regex' => __('Enter the payment ID printed on the receipt.'),
            'national_matricule.required' => __('Enter the national matricule printed on the receipt.'),
            'national_matricule.regex' => __('Enter the national matricule printed on the receipt.'),
            'paid_on.before_or_equal' => __('A payment cannot be dated in the future.'),
            'scan.mimes' => __('Attach a photo or a PDF.'),
            'scan.max' => __('The file must be 5 MB or smaller.'),
        ];
    }
}
