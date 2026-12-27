import { useForm } from '@inertiajs/react';
import { setSalary } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { moneyNumber, moneyUnits } from '@/lib/money';
import {
    ErrorText,
    Select,
    fieldInputClass,
    fieldLabelClass,
    outlineButtonClass,
    segmentClass,
    solidButtonClass,
} from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { monthYear } from '../ui';
import {
    type PayForms,
    type Salary,
    type SalaryTerms,
    nextSalaryText,
    salaryText,
} from './model';
import { useEscape } from './use-escape';

const BASES: { value: Salary['basis']; label: string }[] = [
    { value: 'monthly', label: 'Fixed each month' },
    { value: 'per_period', label: 'Per period taught' },
];

/** Setting what a school-paid teacher earns, and from which month. */
export function SalaryDialog({
    teacher,
    terms,
    forms,
    currency,
    onClose,
}: {
    teacher: { id: string; name: string };
    terms: SalaryTerms;
    forms: PayForms;
    currency: string;
    onClose: () => void;
}) {
    // A month already paid keeps the salary it was paid at.
    const months = forms.startMonths.filter(
        (month) =>
            terms.last_paid_month === null || month > terms.last_paid_month,
    );
    const form = useForm({
        basis: terms.current?.basis ?? 'monthly',
        amount: terms.current ? String(terms.current.amount) : '',
        starts_month: months.includes(forms.thisMonth)
            ? forms.thisMonth
            : (months[months.length - 1] ?? ''),
    });
    const { data, errors, processing } = form;
    const dialog = useEscape(onClose);

    /** An error has said its piece once the field it is about changes. */
    function setData(field: keyof typeof data, value: string) {
        form.setData(field, value);
        form.clearErrors(field);
    }

    const units = moneyUnits(data.amount) ?? 0n;
    const chosen: Salary = {
        basis: data.basis,
        amount: moneyNumber(units),
        starts_month: data.starts_month,
    };
    const overtaken =
        terms.next !== null && data.starts_month < terms.next.starts_month;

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
                aria-labelledby="salary-title"
                onSubmit={(event) => {
                    event.preventDefault();
                    form.put(setSalary.url(teacher.id), {
                        preserveScroll: true,
                        onSuccess: onClose,
                    });
                }}
                className="flex w-full max-w-[480px] flex-col rounded-lg bg-white"
            >
                <div className="flex flex-col gap-1 px-4 pt-6 pb-5 sm:px-6">
                    <h2
                        id="salary-title"
                        className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text"
                    >
                        {terms.current || terms.next
                            ? t('Change salary')
                            : t('Set salary')}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {terms.current
                            ? t(':name now earns :salary.', {
                                  name: teacher.name,
                                  salary: salaryText(terms.current, currency),
                              })
                            : t('What the school pays :name.', {
                                  name: teacher.name,
                              })}
                    </p>
                </div>

                <div className="flex flex-col gap-5 px-4 pb-6 sm:px-6">
                    <div className="flex flex-col gap-2">
                        <span className={fieldLabelClass}>
                            {t('How the teacher is paid')}
                        </span>
                        <div
                            role="radiogroup"
                            aria-label={t('How the teacher is paid')}
                            className="flex gap-2"
                        >
                            {BASES.map((basis) => (
                                <button
                                    key={basis.value}
                                    type="button"
                                    role="radio"
                                    aria-checked={data.basis === basis.value}
                                    onClick={() =>
                                        setData('basis', basis.value)
                                    }
                                    className={segmentClass(
                                        data.basis === basis.value,
                                    )}
                                >
                                    {t(basis.label)}
                                </button>
                            ))}
                        </div>
                        <ErrorText message={errors.basis} />
                    </div>

                    <div className="flex flex-col gap-4 sm:flex-row">
                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                            <label
                                htmlFor="salary-amount"
                                className={fieldLabelClass}
                            >
                                {data.basis === 'monthly'
                                    ? t('Amount a month')
                                    : t('Rate for one period')}
                            </label>
                            <span className="relative">
                                <input
                                    id="salary-amount"
                                    type="text"
                                    inputMode="decimal"
                                    autoFocus
                                    autoComplete="off"
                                    aria-invalid={Boolean(errors.amount)}
                                    value={data.amount}
                                    onChange={(event) =>
                                        setData(
                                            'amount',
                                            event.target.value
                                                .replace(/,/g, '.')
                                                .replace(/[^\d.]/g, ''),
                                        )
                                    }
                                    className={`${fieldInputClass} pr-14 tabular-nums ${errors.amount ? 'border-danger' : ''}`}
                                />
                                <span
                                    aria-hidden="true"
                                    className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[13px] text-text-muted"
                                >
                                    {currency}
                                </span>
                            </span>
                            <ErrorText message={errors.amount} />
                        </div>
                        <div className="flex min-w-0 flex-1 flex-col gap-2">
                            <span className={fieldLabelClass}>
                                {t('Starting from')}
                            </span>
                            <Select
                                label={t('Starting from')}
                                value={data.starts_month}
                                onChange={(month) =>
                                    setData('starts_month', month)
                                }
                                options={months.map((month) => ({
                                    value: month,
                                    label: monthYear(month),
                                }))}
                            />
                            <ErrorText message={errors.starts_month} />
                        </div>
                    </div>

                    <div
                        role="status"
                        className="flex flex-col gap-1 rounded-md bg-surface p-[14px] text-[13px] leading-[19px]"
                    >
                        <p className="text-text">
                            {units > 0n && data.starts_month
                                ? nextSalaryText(chosen, currency)
                                : t(
                                      'Enter an amount to see what will be paid.',
                                  )}
                        </p>
                        <p className="text-text-muted">
                            {data.basis === 'monthly'
                                ? t(
                                      'The first month is owed in full, even if the teacher starts partway through it.',
                                  )
                                : t(
                                      'Each month, enter the periods taught when you record the payment.',
                                  )}
                        </p>
                        {terms.last_paid_month && (
                            <p className="text-text-muted">
                                {t(
                                    ':month is already paid for, so a new salary starts after it.',
                                    {
                                        month: monthYear(terms.last_paid_month),
                                    },
                                )}
                            </p>
                        )}
                        {overtaken && terms.next && (
                            <p className="text-text-muted">
                                {t('Already set to follow: :salary.', {
                                    salary: nextSalaryText(
                                        terms.next,
                                        currency,
                                    ),
                                })}
                            </p>
                        )}
                    </div>
                </div>

                <div className="flex justify-end gap-2 rounded-b-lg border-t border-solid border-border bg-surface px-4 py-4 sm:px-6">
                    <button
                        type="button"
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Cancel')}
                    </button>
                    <button
                        type="submit"
                        disabled={processing}
                        className={solidButtonClass}
                    >
                        {t('Save salary')}
                    </button>
                </div>
            </form>
        </div>
    );
}
