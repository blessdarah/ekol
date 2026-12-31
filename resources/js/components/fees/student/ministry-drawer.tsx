import { useForm } from '@inertiajs/react';
import { useEffect } from 'react';
import { store } from '@/actions/App/Http/Controllers/MinistryReceiptController';
import { moneyUnits } from '@/lib/money';
import { t } from '../../../lib/i18n';
import { DateInput } from '../../date-input';
import { ErrorText, fieldLabelClass } from '../../structure/ui';
import { figure } from '../ui';
import { type Invoice } from './model';

const inputClass =
    'h-10 w-full rounded-md border border-solid border-border px-3 tabular-nums text-[14px] leading-[18px] font-normal text-text outline-none focus:border-primary';

/** Copying a receipt a parent brought from the ministry's portal. */
export function MinistryDrawer({
    invoice,
    studentId,
    currency,
    today,
    matricule,
    onClose,
}: {
    invoice: Invoice;
    studentId: string;
    currency: string;
    today: string;
    matricule: string | null;
    onClose: () => void;
}) {
    const form = useForm<{
        invoice_id: string;
        reference: string;
        national_matricule: string;
        amount: string;
        paid_on: string;
        scan: File | null;
    }>({
        invoice_id: invoice.id,
        reference: '',
        national_matricule: matricule ?? '',
        amount: '',
        paid_on: '',
        scan: null,
    });
    const { data, setData, processing } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const amount = moneyUnits(data.amount) ?? 0n;
    const owed = moneyUnits(invoice.ministry.balance) ?? 0n;

    useEffect(() => {
        function onKeyDown(event: KeyboardEvent) {
            if (event.key === 'Escape') {
                onClose();
            }
        }

        document.addEventListener('keydown', onKeyDown);

        return () => document.removeEventListener('keydown', onKeyDown);
    }, [onClose]);

    return (
        <div
            className="fixed inset-0 z-40 flex justify-end bg-text/20"
            onClick={onClose}
        >
            <form
                role="dialog"
                aria-modal="true"
                aria-label={t('Ministry receipt')}
                onClick={(event) => event.stopPropagation()}
                onSubmit={(event) => {
                    event.preventDefault();
                    form.post(store.url(studentId), {
                        preserveScroll: true,
                        onSuccess: onClose,
                    });
                }}
                className="flex h-full w-full max-w-[400px] flex-col border-l border-solid border-border bg-white"
            >
                <div className="flex items-center justify-between border-b border-solid border-border px-6 pt-6 pb-5">
                    <h2 className="font-display text-[20px] leading-6 font-bold tracking-[-0.01em] text-text">
                        {t('Ministry receipt')}
                    </h2>
                    <button
                        type="button"
                        aria-label={t('Close')}
                        onClick={onClose}
                        className="rounded-sm p-1 hover:bg-surface"
                    >
                        <svg width="18" height="18" viewBox="0 0 24 24">
                            <path
                                d="M6 6l12 12M18 6L6 18"
                                fill="none"
                                stroke="var(--color-text-muted)"
                                strokeWidth="2"
                                strokeLinecap="round"
                            />
                        </svg>
                    </button>
                </div>
                <div className="flex flex-1 flex-col gap-5 overflow-y-auto p-6">
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {t(
                            'Copy the receipt downloaded from cartescolaire.cm. Nothing comes off the bill until you have found the payment there.',
                        )}
                    </p>
                    <label
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('Payment ID')}
                        <input
                            type="text"
                            autoFocus
                            autoComplete="off"
                            maxLength={60}
                            value={data.reference}
                            onChange={(event) =>
                                setData('reference', event.target.value)
                            }
                            className={inputClass}
                        />
                        <ErrorText message={errors.reference} />
                    </label>
                    <label
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('National matricule')}
                        <input
                            type="text"
                            autoComplete="off"
                            maxLength={40}
                            value={data.national_matricule}
                            onChange={(event) =>
                                setData(
                                    'national_matricule',
                                    event.target.value,
                                )
                            }
                            className={inputClass}
                        />
                        <ErrorText message={errors.national_matricule} />
                    </label>
                    <div className="flex flex-col gap-[6px]">
                        <label
                            htmlFor="ministry-amount"
                            className={fieldLabelClass}
                        >
                            {t('Amount in :currency, without charges', {
                                currency,
                            })}
                        </label>
                        <input
                            id="ministry-amount"
                            type="text"
                            inputMode="decimal"
                            value={data.amount}
                            onChange={(event) =>
                                setData(
                                    'amount',
                                    event.target.value
                                        .replace(/,/g, '.')
                                        .replace(/[^\d.]/g, ''),
                                )
                            }
                            className={inputClass}
                        />
                        {amount > owed && (
                            <p className="text-[12px] leading-4 text-warning-text">
                                {t(
                                    'The ministry is still owed :amount on this bill. The rest will be flagged as extra.',
                                    {
                                        amount: figure(
                                            invoice.ministry.balance,
                                        ),
                                    },
                                )}
                            </p>
                        )}
                        <ErrorText message={errors.amount} />
                    </div>
                    <div
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('Paid on')}
                        <DateInput
                            value={data.paid_on}
                            max={today}
                            onChange={(iso) => setData('paid_on', iso)}
                        />
                        <ErrorText message={errors.paid_on} />
                    </div>
                    <label
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('Photo or PDF of the receipt (optional)')}
                        <input
                            type="file"
                            accept="image/jpeg,image/png,image/webp,application/pdf"
                            onChange={(event) =>
                                setData('scan', event.target.files?.[0] ?? null)
                            }
                            className="w-full text-[13px] font-normal text-text-muted file:mr-3 file:h-9 file:rounded-md file:border file:border-solid file:border-border file:bg-white file:px-3 file:text-[13px] file:font-medium file:text-text"
                        />
                        <ErrorText message={errors.scan} />
                    </label>
                    <ErrorText message={errors.invoice_id} />
                </div>
                <div className="flex justify-end gap-2 border-t border-solid border-border px-6 py-4">
                    <button
                        type="button"
                        onClick={onClose}
                        className="flex h-9 items-center rounded-md px-[14px] text-[14px] leading-[18px] font-medium text-primary hover:bg-surface"
                    >
                        {t('Cancel')}
                    </button>
                    <button
                        type="submit"
                        disabled={
                            processing ||
                            amount <= 0n ||
                            !data.paid_on ||
                            !data.reference.trim() ||
                            !data.national_matricule.trim()
                        }
                        className="flex h-9 items-center rounded-md bg-primary px-4 text-[14px] leading-[18px] font-semibold text-white hover:bg-primary-hover disabled:opacity-40"
                    >
                        {t('Save receipt')}
                    </button>
                </div>
            </form>
        </div>
    );
}
