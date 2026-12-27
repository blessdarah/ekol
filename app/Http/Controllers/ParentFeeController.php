<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsFeeReceipt;
use App\Models\Invoice;
use App\Models\MinistryReceipt;
use App\Models\Money;
use App\Models\Payment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A parent reading their child's fees: what is owed and when, what is
 * paid at the school and what on the ministry's portal, and receipts.
 * Nothing is paid through Campus.
 */
class ParentFeeController extends Controller
{
    use BuildsFeeReceipt;

    public function show(Request $request): Response|RedirectResponse
    {
        $student = Student::forParentSelection($request->session()->get('parent'));

        if (! $student) {
            return redirect()->route('parents');
        }

        $invoice = $student->openInvoice()
            ?? $student->invoices()->with(['installments', 'lines', 'payments', 'exemption'])->latest('issued_on')->first();
        $ledger = $invoice?->ledger();

        return Inertia::render('parents/fees', [
            'issuer' => $student->school->issuer(),
            'student' => $student->parentCard(),
            'payUrl' => MinistryReceipt::PAY_URL,
            'fees' => $ledger ? [
                'year' => $invoice->term?->academicYear?->label,
                'due' => $ledger['due'],
                'paid' => $ledger['paid'],
                'balance' => $ledger['balance'],
                'overdue' => $ledger['overdue'],
                'school' => $ledger['school'],
                'ministry' => $ledger['ministry'],
                'installments' => $ledger['installments'],
                'items' => $ledger['items'],
            ] : null,
            'payments' => Payment::whereIn('invoice_id', Invoice::where('student_id', $student->id)->select('id'))
                ->orderByDesc('received_at')
                ->orderByDesc('receipt_no')
                ->get()
                ->map(fn (Payment $payment) => [
                    'id' => $payment->id,
                    'on' => $payment->received_at->toDateString(),
                    'method' => $payment->method->label(),
                    'amount' => Money::number(Money::units($payment->amount)),
                    'receipt' => $payment->receipt_no,
                ]),
            'waiting' => MinistryReceipt::where('student_id', $student->id)
                ->where('status', MinistryReceipt::TO_CHECK)
                ->oldest()
                ->get()
                ->map(fn (MinistryReceipt $receipt) => [
                    'id' => $receipt->id,
                    'reference' => $receipt->reference,
                    'amount' => Money::number(Money::units($receipt->amount)),
                ]),
        ]);
    }

    public function receipt(Request $request, string $payment): Response|RedirectResponse
    {
        $student = Student::forParentSelection($request->session()->get('parent'));

        if (! $student) {
            return redirect()->route('parents');
        }

        $target = Payment::whereKey($payment)
            ->whereHas('invoice', fn ($query) => $query->where('student_id', $student->id))
            ->firstOrFail();

        return Inertia::render('parents/receipt', $this->feeReceipt($student->school, $target));
    }
}
