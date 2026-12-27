<?php

namespace App\Http\Controllers;

use App\Actions\Staff\CancelStaffPayment;
use App\Actions\Staff\RecordStaffPayment;
use App\Http\Requests\Staff\RecordStaffPaymentRequest;
use App\Models\StaffPayment;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class StaffPaymentController extends Controller
{
    public function store(RecordStaffPaymentRequest $request, RecordStaffPayment $record, string $staff): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $member = User::where('school_id', $school->id)->ptaTeachers()->whereKey($staff)->firstOrFail();

        /** @var array{month: string, amount: string, method: string, date: string, reference?: string|null, periods?: int|null} $data */
        $data = $request->validated();
        $record->handle($school, $member, $request->user(), $data);

        $this->notify('Payment recorded.');

        return back();
    }

    public function cancel(Request $request, CancelStaffPayment $cancel, string $staff, string $payment): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $target = StaffPayment::where('school_id', $school->id)
            ->where('staff_id', $staff)
            ->standing()
            ->whereKey($payment)
            ->firstOrFail();
        $cancel->handle($school, $target, $request->user());

        $this->notify('Payment cancelled.');

        return back();
    }
}
