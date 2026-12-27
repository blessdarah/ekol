<?php

namespace App\Http\Requests\Staff;

use App\Enums\PaymentMethod;
use App\Http\Requests\SchoolRequest;
use App\Http\StaffPayPresentation;
use App\Models\StaffPay;
use Closure;
use Illuminate\Validation\Rule;

class RecordStaffPaymentRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('pay-staff');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'month' => ['required', 'string', 'date_format:Y-m', function (string $attribute, mixed $value, Closure $fail): void {
                if (is_string($value) && $value > StaffPay::thisMonth()) {
                    $fail(__('A month that has not started cannot be paid yet.'));
                }
            }],
            'periods' => ['nullable', 'integer', 'min:1', 'max:400'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:99999999.99'],
            'method' => ['required', Rule::in(StaffPayPresentation::METHODS)],
            'reference' => ['nullable', 'required_unless:method,'.PaymentMethod::Cash->value, 'string', 'max:60'],
            'date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => __('Enter the amount.'),
            'periods.min' => __('Enter the periods taught this month.'),
            'reference.required_unless' => __('Enter the transaction reference.'),
            'date.before_or_equal' => __('A payment cannot be dated in the future.'),
        ];
    }
}
