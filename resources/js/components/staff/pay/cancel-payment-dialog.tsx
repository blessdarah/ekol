import { useForm } from '@inertiajs/react';
import { cancel } from '@/actions/App/Http/Controllers/StaffPaymentController';
import { outlineButtonClass } from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { longDate, monthYear } from '../ui';
import { type SalaryPayment, money } from './model';
import { useEscape } from './use-escape';

/** Asks before a payment recorded by mistake stops counting. */
export function CancelPaymentDialog({
    teacher,
    month,
    payment,
    currency,
    onClose,
}: {
    teacher: { id: string; name: string };
    month: string;
    payment: SalaryPayment;
    currency: string;
    onClose: () => void;
}) {
    const form = useForm({});
    const dialog = useEscape(onClose);

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <form
                ref={dialog}
                role="dialog"
                aria-modal="true"
                aria-labelledby="cancel-payment-title"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.delete(
                        cancel.url({ staff: teacher.id, payment: payment.id }),
                        { preserveScroll: true, onSuccess: onClose },
                    );
                }}
                className="flex w-full max-w-[440px] flex-col gap-5 rounded-lg bg-white p-6"
            >
                <div className="flex flex-col gap-2">
                    <h2
                        id="cancel-payment-title"
                        className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text"
                    >
                        {t('Cancel this payment?')}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text">
                        {t(':amount to :name for :month, paid on :date.', {
                            amount: money(payment.amount, currency),
                            name: teacher.name,
                            month: monthYear(month),
                            date: longDate(payment.paid_on),
                        })}
                    </p>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {t(
                            'Do this only if it was recorded by mistake. The amount goes back to what is owed, and the log keeps who cancelled it.',
                        )}
                    </p>
                </div>
                <div className="flex justify-end gap-2">
                    <button
                        type="button"
                        autoFocus
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Keep it')}
                    </button>
                    <button
                        type="submit"
                        disabled={form.processing}
                        className="flex h-9 items-center justify-center rounded-md bg-danger px-4 text-[13px] leading-4 font-semibold text-white hover:opacity-90 disabled:opacity-50"
                    >
                        {t('Cancel payment')}
                    </button>
                </div>
            </form>
        </div>
    );
}
