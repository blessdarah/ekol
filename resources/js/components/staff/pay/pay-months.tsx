import { useState } from 'react';
import { t } from '../../../lib/i18n';
import { figure } from '../../fees/ui';
import { longDate, monthYear, sectionLabelClass } from '../ui';
import {
    type PayMonth,
    type PtaTeacher,
    type SalaryPayment,
    canPay,
    money,
    salaryText,
} from './model';
import { PayPill } from './pay-pill';

const SHOWN = 12;

const linkClass =
    'text-[13px] leading-4 font-medium text-primary hover:underline';

/** Every month since the salary began, with the payments made for it. */
export function PayMonths({
    teacher,
    months,
    currency,
    onPay,
    onCancel,
}: {
    teacher: PtaTeacher;
    months: PayMonth[];
    currency: string;
    onPay: (month: PayMonth) => void;
    onCancel: (month: string, payment: SalaryPayment) => void;
}) {
    const [all, setAll] = useState(false);
    const listed = all ? months : months.slice(0, SHOWN);

    return (
        <section className="flex flex-col gap-3">
            <p className={sectionLabelClass}>{t('Month by month')}</p>
            {months.length === 0 ? (
                <p className="rounded-md bg-surface p-4 text-[13px] leading-[19px] text-text">
                    {teacher.terms.next
                        ? t(
                              'Nothing is owed before :month, when the salary starts.',
                              {
                                  month: monthYear(
                                      teacher.terms.next.starts_month,
                                  ),
                              },
                          )
                        : t(
                              'Nothing is owed yet. Months appear here once a salary is set.',
                          )}
                </p>
            ) : (
                <ul className="flex flex-col rounded-lg border border-solid border-border">
                    {listed.map((pay) => (
                        <li
                            key={pay.month}
                            className="flex flex-col gap-3 border-b border-solid border-border p-4 last:border-b-0"
                        >
                            <div className="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <span className="text-[14px] leading-[18px] font-semibold text-text">
                                    {monthYear(pay.month)}
                                </span>
                                <PayPill state={pay.state} />
                                {canPay(teacher, pay) && (
                                    <button
                                        type="button"
                                        onClick={() => onPay(pay)}
                                        className={`ml-auto ${linkClass}`}
                                    >
                                        {t('Record payment')}
                                    </button>
                                )}
                            </div>
                            <p className="text-[13px] leading-[19px] text-text-muted">
                                {summary(pay, currency)}
                            </p>
                            {pay.payments.map((payment) => (
                                <div
                                    key={payment.id}
                                    className="flex items-start justify-between gap-3 rounded-md bg-surface px-3 py-2"
                                >
                                    <div className="flex min-w-0 flex-col gap-[2px]">
                                        <span className="font-mono text-[13px] leading-[18px] text-text">
                                            {money(payment.amount, currency)}
                                        </span>
                                        <span className="text-[12px] leading-[17px] break-words text-text-muted">
                                            {[
                                                longDate(payment.paid_on),
                                                payment.method,
                                                payment.reference,
                                                payment.by
                                                    ? t('recorded by :name', {
                                                          name: payment.by,
                                                      })
                                                    : null,
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </span>
                                    </div>
                                    <button
                                        type="button"
                                        aria-label={t(
                                            'Cancel the payment of :amount',
                                            {
                                                amount: money(
                                                    payment.amount,
                                                    currency,
                                                ),
                                            },
                                        )}
                                        onClick={() =>
                                            onCancel(pay.month, payment)
                                        }
                                        className="shrink-0 py-[2px] text-[13px] leading-4 font-medium text-text-muted hover:text-danger hover:underline"
                                    >
                                        {t('Cancel')}
                                    </button>
                                </div>
                            ))}
                        </li>
                    ))}
                </ul>
            )}
            {!all && months.length > SHOWN && (
                <button
                    type="button"
                    onClick={() => setAll(true)}
                    className={`self-start ${linkClass}`}
                >
                    {t('Show earlier months')}
                </button>
            )}
        </section>
    );
}

/** "75,000 XAF a month · 25,000 still owed". */
function summary(pay: PayMonth, currency: string): string {
    return [
        pay.salary ? salaryText(pay.salary, currency) : null,
        pay.periods !== null
            ? t(':count periods, :due due', {
                  count: pay.periods,
                  due: figure(pay.due ?? 0),
              })
            : null,
        pay.owed > 0
            ? t(':amount still owed', { amount: figure(pay.owed) })
            : null,
    ]
        .filter(Boolean)
        .join(' · ');
}
