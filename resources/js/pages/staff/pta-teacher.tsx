import { Head, Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { show as staffRecord } from '@/actions/App/Http/Controllers/StaffController';
import { CancelPaymentDialog } from '../../components/staff/pay/cancel-payment-dialog';
import {
    type PayForms,
    type PayMonth,
    type PtaTeacher,
    type Salary,
    type SalaryPayment,
    nextSalaryText,
    salaryText,
} from '../../components/staff/pay/model';
import { PayHeader } from '../../components/staff/pay/pay-header';
import { PayMonths } from '../../components/staff/pay/pay-months';
import { PaymentDrawer } from '../../components/staff/pay/payment-drawer';
import { SalaryDialog } from '../../components/staff/pay/salary-dialog';
import {
    SplitLayout,
    longDate,
    monthYear,
    sectionLabelClass,
} from '../../components/staff/ui';
import {
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface PtaTeacherProps {
    currency: string;
    forms: PayForms;
    teacher: PtaTeacher;
    salaries: (Salary & { by: string | null; on: string | null })[];
    months: PayMonth[];
}

function PtaTeacherPay({
    currency,
    forms,
    teacher,
    salaries,
    months,
}: PtaTeacherProps) {
    const { can } = usePage<{ can: Record<string, boolean> }>().props;
    const [setting, setSetting] = useState(false);
    const [paying, setPaying] = useState<PayMonth | null>(null);
    const [cancelling, setCancelling] = useState<{
        month: string;
        payment: SalaryPayment;
    } | null>(null);
    const { terms } = teacher;
    const settable = can['set-salaries'] && teacher.is_pta;

    return (
        <div className="flex flex-col gap-7">
            <Head title={teacher.name} />
            <PayHeader
                teacher={teacher.name}
                title={teacher.name}
                meta={[
                    teacher.role_label,
                    teacher.subjects.join(', '),
                    teacher.is_pta
                        ? t('PTA teacher')
                        : t('No longer school-paid'),
                ]
                    .filter(Boolean)
                    .join(' · ')}
                action={
                    can['manage-staff'] && (
                        <Link
                            href={staffRecord.url(teacher.id)}
                            className={outlineButtonClass}
                        >
                            {t('Open staff record')}
                        </Link>
                    )
                }
            />

            <SplitLayout
                aside={
                    <section className="flex flex-col gap-3">
                        <p className={sectionLabelClass}>
                            {t('Salary history')}
                        </p>
                        {salaries.length === 0 ? (
                            <p className="text-[13px] leading-[19px] text-text-muted">
                                {t('Each salary you set is kept here.')}
                            </p>
                        ) : (
                            <ol className="flex flex-col">
                                {salaries.map((salary) => (
                                    <li
                                        key={salary.starts_month}
                                        className="flex flex-col gap-[2px] border-t border-solid border-border py-3 last:border-b"
                                    >
                                        <span className="text-[14px] leading-[18px] text-text">
                                            {nextSalaryText(salary, currency)}
                                        </span>
                                        <span className="text-[12px] leading-[17px] text-text-muted">
                                            {salary.by
                                                ? t('Set by :name on :date', {
                                                      name: salary.by,
                                                      date: longDate(salary.on),
                                                  })
                                                : t('Set on :date', {
                                                      date: longDate(salary.on),
                                                  })}
                                        </span>
                                    </li>
                                ))}
                            </ol>
                        )}
                    </section>
                }
            >
                {teacher.is_pta && (
                    <section className="flex flex-wrap items-center justify-between gap-4 rounded-lg border border-solid border-border p-4 sm:p-5">
                        <div className="flex min-w-0 flex-col gap-1">
                            <p className={sectionLabelClass}>{t('Salary')}</p>
                            <p className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text">
                                {terms.current
                                    ? salaryText(terms.current, currency)
                                    : t('Not set')}
                            </p>
                            <p className="text-[13px] leading-[19px] text-text-muted">
                                {terms.current
                                    ? t('since :month', {
                                          month: monthYear(
                                              terms.current.starts_month,
                                          ),
                                      })
                                    : !terms.next &&
                                      (settable
                                          ? t(
                                                'Set a salary to start recording payments.',
                                            )
                                          : t(
                                                'The principal or an administrator sets it.',
                                            ))}
                                {terms.next &&
                                    `${terms.current ? ' · ' : ''}${t('Then :salary', { salary: nextSalaryText(terms.next, currency) })}`}
                            </p>
                        </div>
                        {settable && (
                            <button
                                type="button"
                                onClick={() => setSetting(true)}
                                className={
                                    terms.current || terms.next
                                        ? outlineButtonClass
                                        : solidButtonClass
                                }
                            >
                                {terms.current || terms.next
                                    ? t('Change salary')
                                    : t('Set salary')}
                            </button>
                        )}
                    </section>
                )}

                <PayMonths
                    teacher={teacher}
                    months={months}
                    currency={currency}
                    onPay={setPaying}
                    onCancel={(month, payment) =>
                        setCancelling({ month, payment })
                    }
                />
            </SplitLayout>

            {setting && (
                <SalaryDialog
                    teacher={teacher}
                    terms={terms}
                    forms={forms}
                    currency={currency}
                    onClose={() => setSetting(false)}
                />
            )}
            {paying && (
                <PaymentDrawer
                    teacher={teacher}
                    pay={paying}
                    forms={forms}
                    currency={currency}
                    onClose={() => setPaying(null)}
                />
            )}
            {cancelling && (
                <CancelPaymentDialog
                    teacher={teacher}
                    month={cancelling.month}
                    payment={cancelling.payment}
                    currency={currency}
                    onClose={() => setCancelling(null)}
                />
            )}
        </div>
    );
}

export default withAppShell(PtaTeacherPay);
