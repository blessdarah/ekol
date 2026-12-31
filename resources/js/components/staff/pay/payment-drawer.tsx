import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { store } from '@/actions/App/Http/Controllers/StaffPaymentController';
import { moneyDecimal, moneyNumber, moneyUnits } from '@/lib/money';
import { DateInput } from '../../date-input';
import { figure } from '../../fees/ui';
import {
    ErrorText,
    capsLabelClass,
    fieldInputClass,
    fieldLabelClass,
} from '../../structure/ui';
import { t, tChoice } from '../../../lib/i18n';
import { monthYear } from '../ui';
import { type PayForms, type PayMonth, salaryText } from './model';
import { useEscape } from './use-escape';

/** Recording money given to a PTA teacher for one month. */
export function PaymentDrawer({
    teacher,
    pay,
    forms,
    currency,
    onClose,
}: {
    teacher: { id: string; name: string };
    pay: PayMonth;
    forms: PayForms;
    currency: string;
    onClose: () => void;
}) {
    const perPeriod = pay.salary?.basis === 'per_period';
    const form = useForm({
        month: pay.month,
        periods: perPeriod ? String(pay.periods ?? (pay.logged || '')) : '',
        amount: '',
        method: 'cash',
        reference: '',
        date: forms.today,
    });
    const { data, errors, processing } = form;
    // Until someone types an amount, it follows what is owed.
    const [typed, setTyped] = useState<string | null>(null);
    const dialog = useEscape(onClose);

    /** An error has said its piece once the field it is about changes. */
    function setData(field: keyof typeof data, value: string) {
        form.setData(field, value);
        form.clearErrors(field, 'amount');
    }

    const counted = !perPeriod || Number(data.periods) > 0;
    const rate = moneyUnits(pay.salary?.amount ?? 0) ?? 0n;
    const due = perPeriod ? rate * BigInt(data.periods || '0') : rate;
    const paid = moneyUnits(pay.paid) ?? 0n;
    const owed = due > paid ? due - paid : 0n;
    const amount = typed ?? (owed > 0n ? String(moneyNumber(owed)) : '');
    const units = moneyUnits(amount) ?? 0n;
    const over = units > owed;
    const after = over ? 0n : owed - units;

    return (
        <div
            className="fixed inset-0 z-50 flex justify-end bg-text/20"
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
                aria-labelledby="salary-payment-title"
                onSubmit={(event) => {
                    event.preventDefault();

                    if (perPeriod && !Number(data.periods)) {
                        form.clearErrors();
                        form.setError(
                            'periods',
                            t('Enter the periods taught this month.'),
                        );

                        return;
                    }

                    form.transform((values) => ({
                        ...values,
                        periods: perPeriod ? values.periods || null : null,
                        amount: units > 0n ? moneyDecimal(units) : '',
                        reference: values.reference.trim() || null,
                    }));
                    form.post(store.url(teacher.id), {
                        preserveScroll: true,
                        onSuccess: onClose,
                    });
                }}
                className="flex h-full w-full max-w-[400px] flex-col border-l border-solid border-border bg-white shadow-[-12px_0_32px_color-mix(in_srgb,var(--color-text)_5.88%,transparent)]"
            >
                <div className="flex items-start justify-between gap-3 border-b border-solid border-border px-6 pt-6 pb-5">
                    <div className="flex min-w-0 flex-col gap-1">
                        <h2
                            id="salary-payment-title"
                            className="font-display text-[20px] leading-6 font-bold tracking-[-0.01em] text-text"
                        >
                            {t('Record payment')}
                        </h2>
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {teacher.name} · {monthYear(pay.month)}
                        </p>
                    </div>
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
                    {perPeriod && (
                        <div className="flex flex-col gap-[6px]">
                            <label
                                htmlFor="salary-periods"
                                className={fieldLabelClass}
                            >
                                {t('Periods taught in :month', {
                                    month: monthYear(pay.month),
                                })}
                            </label>
                            <input
                                id="salary-periods"
                                type="text"
                                inputMode="numeric"
                                autoFocus
                                autoComplete="off"
                                value={data.periods}
                                onChange={(event) =>
                                    setData(
                                        'periods',
                                        event.target.value
                                            .replace(/\D/g, '')
                                            .slice(0, 3),
                                    )
                                }
                                className={`${fieldInputClass} tabular-nums ${errors.periods ? 'border-danger' : ''}`}
                            />
                            <p className="text-[12px] leading-[18px] text-text-muted">
                                {pay.logged > 0
                                    ? tChoice(
                                          '{1} The teaching log has :count lesson this month. Check it against your own count.|[2,*] The teaching log has :count lessons this month. Check it against your own count.',
                                          pay.logged,
                                      )
                                    : t(
                                          'The teaching log has no lessons for this month, so enter your own count.',
                                      )}
                            </p>
                            <ErrorText message={errors.periods} />
                        </div>
                    )}

                    <div className="flex flex-col gap-[6px]">
                        <label
                            htmlFor="salary-paid"
                            className={fieldLabelClass}
                        >
                            {t('Amount paid')}
                        </label>
                        <div
                            className={`flex h-10 shrink-0 items-center justify-between rounded-md border border-solid px-[14px] ${(over && units > 0n) || errors.amount ? 'border-danger' : 'border-border focus-within:border-primary'}`}
                        >
                            <input
                                id="salary-paid"
                                type="text"
                                inputMode="decimal"
                                autoFocus={!perPeriod}
                                autoComplete="off"
                                value={amount}
                                onChange={(event) => {
                                    form.clearErrors('amount');
                                    setTyped(
                                        event.target.value
                                            .replace(/,/g, '.')
                                            .replace(/[^\d.]/g, ''),
                                    );
                                }}
                                className="w-full min-w-0 bg-transparent text-[14px] leading-[18px] font-normal text-text tabular-nums outline-none"
                            />
                            <span className="shrink-0 text-[14px] leading-[18px] font-medium text-text-muted">
                                {currency}
                            </span>
                        </div>
                        <ErrorText
                            message={
                                errors.amount ??
                                (over && owed > 0n
                                    ? t(
                                          'That is more than the :balance still owed.',
                                          {
                                              balance: figure(
                                                  moneyNumber(owed),
                                              ),
                                          },
                                      )
                                    : undefined)
                            }
                        />
                    </div>

                    <div className="flex flex-col gap-2 rounded-md bg-surface p-[14px]">
                        <p className={capsLabelClass}>{monthYear(pay.month)}</p>
                        <Line
                            label={
                                pay.salary
                                    ? salaryText(pay.salary, currency)
                                    : ''
                            }
                            value={counted ? figure(moneyNumber(due)) : '—'}
                        />
                        {paid > 0n && (
                            <Line
                                label={t('Already paid')}
                                value={figure(moneyNumber(paid))}
                            />
                        )}
                        <Line
                            label={t('Still owed after this')}
                            value={counted ? figure(moneyNumber(after)) : '—'}
                            tone={
                                !counted
                                    ? 'text-text-muted'
                                    : after > 0n
                                      ? 'text-warning-text'
                                      : 'text-success'
                            }
                        />
                    </div>

                    <div className="flex flex-col gap-[6px]">
                        <span className={fieldLabelClass}>{t('Method')}</span>
                        <div
                            role="radiogroup"
                            aria-label={t('Method')}
                            className="flex rounded-md bg-surface p-[3px]"
                        >
                            {forms.methods.map((method) => {
                                const on = data.method === method.value;

                                return (
                                    <button
                                        key={method.value}
                                        type="button"
                                        role="radio"
                                        aria-checked={on}
                                        onClick={() =>
                                            setData('method', method.value)
                                        }
                                        className={`flex h-[30px] items-center justify-center rounded-[6px] px-2 text-[13px] leading-4 ${
                                            method.value === 'mobile_money'
                                                ? 'flex-[1.4]'
                                                : 'flex-1'
                                        } ${on ? 'bg-white font-semibold text-text shadow-[0_1px_2px_color-mix(in_srgb,var(--color-text)_7.84%,transparent)]' : 'font-medium text-text-muted hover:text-text'}`}
                                    >
                                        {t(method.label)}
                                    </button>
                                );
                            })}
                        </div>
                    </div>

                    <div className="flex flex-col gap-[6px]">
                        <label
                            htmlFor="salary-reference"
                            className={fieldLabelClass}
                        >
                            {data.method === 'cash'
                                ? t('Note (optional)')
                                : t('Transaction ref')}
                        </label>
                        <input
                            id="salary-reference"
                            type="text"
                            maxLength={60}
                            value={data.reference}
                            onChange={(event) =>
                                setData('reference', event.target.value)
                            }
                            className={`${fieldInputClass} ${errors.reference ? 'border-danger' : ''}`}
                        />
                        <ErrorText message={errors.reference} />
                    </div>

                    <div className="flex flex-col gap-[6px]">
                        <span className={fieldLabelClass}>{t('Paid on')}</span>
                        <DateInput
                            aria-label={t('Paid on')}
                            value={data.date}
                            max={forms.today}
                            onChange={(iso) => setData('date', iso)}
                        />
                        <ErrorText message={errors.date} />
                    </div>
                    <ErrorText message={errors.month ?? errors.method} />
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
                        disabled={processing || (over && owed > 0n)}
                        className="flex h-9 items-center rounded-md bg-primary px-4 text-[14px] leading-[18px] font-semibold text-white hover:bg-primary-hover disabled:opacity-40"
                    >
                        {t('Save payment')}
                    </button>
                </div>
            </form>
        </div>
    );
}

function Line({
    label,
    value,
    tone = 'text-text',
}: {
    label: string;
    value: string;
    tone?: string;
}) {
    return (
        <div className="flex justify-between gap-3">
            <span className="text-[13px] leading-4 text-text-muted">
                {label}
            </span>
            <span className={`font-mono text-[13px] leading-4 ${tone}`}>
                {value}
            </span>
        </div>
    );
}
