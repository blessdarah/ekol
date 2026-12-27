<?php

namespace App\Http\Requests\Staff;

use App\Enums\PayBasis;
use App\Http\Requests\SchoolRequest;
use App\Http\StaffPayPresentation;
use Illuminate\Validation\Rule;

class SetSalaryRequest extends SchoolRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('set-salaries');
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'basis' => ['required', Rule::enum(PayBasis::class)],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:99999999.99'],
            'starts_month' => ['required', 'string', Rule::in(StaffPayPresentation::startMonths())],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.required' => __('Enter the amount.'),
            'amount.min' => __('Enter an amount above zero.'),
            'starts_month.in' => __('Choose a month from the list.'),
        ];
    }
}
