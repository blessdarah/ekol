<?php

namespace App\Http\Controllers;

use App\Actions\Fees\CheckMinistryReceipt;
use App\Actions\Fees\RecordMinistryReceipt;
use App\Http\MinistryReceiptPresentation;
use App\Http\Requests\Fees\RecordMinistryReceiptRequest;
use App\Http\Requests\Fees\RefuseMinistryReceiptRequest;
use App\Models\Invoice;
use App\Models\MinistryReceipt;
use App\Models\MobilePayment;
use App\Models\Money;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/**
 * Receipts from the ministry's portal: recorded by the bursar, then
 * counted once the payment has been found on the portal.
 */
class MinistryReceiptController extends Controller
{
    protected const int PER_PAGE = 20;

    protected const array FILTERS = [MinistryReceipt::TO_CHECK, MinistryReceipt::CONFIRMED, MinistryReceipt::REFUSED, 'extra'];

    public function index(Request $request): Response
    {
        $school = $this->schoolContext->school();
        $filter = in_array($request->query('show'), static::FILTERS, true) ? (string) $request->query('show') : MinistryReceipt::TO_CHECK;
        $base = MinistryReceipt::where('school_id', $school->id);
        $listed = $base->clone()
            ->when($filter === 'extra', fn (Builder $query) => $query->whereNotNull('extra_amount'), fn (Builder $query) => $query->where('status', $filter))
            ->with(['student:id,full_name,admission_no', 'payment:id,receipt_no', 'recorder:id,full_name', 'checker:id,full_name'])
            ->when($filter === MinistryReceipt::TO_CHECK, fn (Builder $query) => $query->oldest(), fn (Builder $query) => $query->latest('checked_at'))
            ->paginate(static::PER_PAGE, page: max(1, (int) $request->query('page', 1)));

        return Inertia::render('fees/ministry-receipts', [
            'currency' => $school->currency,
            'portalUrl' => MinistryReceipt::PORTAL_URL,
            'counts' => [
                'to_check' => $base->clone()->where('status', MinistryReceipt::TO_CHECK)->count(),
                'extra' => $base->clone()->whereNotNull('extra_amount')->count(),
            ],
            'confirmedTotal' => Money::number(Money::sum($base->clone()->where('status', MinistryReceipt::CONFIRMED)->pluck('amount'))),
            'show' => $filter,
            'hasMobilePayments' => MobilePayment::where('school_id', $school->id)->exists(),
            'receipts' => [
                'rows' => collect($listed->items())->map(fn (MinistryReceipt $receipt) => [
                    ...MinistryReceiptPresentation::row($receipt),
                    'student' => $receipt->student ? ['id' => $receipt->student_id, 'name' => $receipt->student->full_name, 'matricule' => $receipt->student->admission_no] : null,
                ])->values(),
                'page' => $listed->currentPage(),
                'lastPage' => $listed->lastPage(),
            ],
        ]);
    }

    public function store(RecordMinistryReceiptRequest $request, string $student, RecordMinistryReceipt $record): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $target = Student::where('school_id', $school->id)->whereKey($student)->firstOrFail();
        $data = $request->validated();
        $invoice = Invoice::whereKey($data['invoice_id'])->with('lines')->firstOrFail();
        $path = $request->file('scan')?->store("ministry-receipts/{$school->id}", 'local') ?: null;

        try {
            $record->handle($school, $target, $invoice, $request->user(), $data, $path);
        } catch (Throwable $error) {
            if ($path !== null) {
                Storage::disk('local')->delete($path);
            }

            throw $error;
        }

        $this->notify('Receipt recorded. It counts once you have found it on the portal.');

        return redirect()->route('fees.student', ['student' => $target->id, 'invoice' => $invoice->id]);
    }

    public function confirm(Request $request, string $receipt, CheckMinistryReceipt $check): RedirectResponse
    {
        $school = $this->schoolContext->school();
        $settled = $check->confirm($school, $this->findReceipt($receipt), $request->user());

        $settled->extra_amount === null
            ? $this->notify('Receipt confirmed and taken off the bill.')
            : $this->notify('Receipt confirmed. It is more than the ministry was owed, so the extra is flagged.', 'info');

        return back();
    }

    public function refuse(RefuseMinistryReceiptRequest $request, string $receipt, CheckMinistryReceipt $check): RedirectResponse
    {
        $check->refuse($this->schoolContext->school(), $this->findReceipt($receipt), $request->user(), $request->validated('reason'));
        $this->notify('Receipt refused. Nothing was taken off the bill.');

        return back();
    }

    /**
     * The photo or PDF of the receipt, for fee roles only.
     */
    public function scan(string $receipt): StreamedResponse
    {
        $path = $this->findReceipt($receipt)->scan_path;

        abort_if($path === null || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, headers: ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    protected function findReceipt(string $id): MinistryReceipt
    {
        return MinistryReceipt::where('school_id', $this->schoolContext->school()->id)->whereKey($id)->firstOrFail();
    }
}
