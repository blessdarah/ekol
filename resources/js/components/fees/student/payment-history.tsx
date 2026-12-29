import { Link } from '@inertiajs/react';
import { receipt } from '@/actions/App/Http/Controllers/FeePaymentController';
import { dayMonth, figure } from '../ui';
import { t } from '../../../lib/i18n';
import { type Invoice } from './model';

/** The payments recorded so far, each with its receipt. */
export function PaymentHistory({ invoice }: { invoice: Invoice }) {
    return (
        <section className="flex flex-col gap-3">
            <h2 className="font-display text-[20px] leading-6 font-bold tracking-[-0.01em] text-text">
                {t('Payment history')}
            </h2>
            {invoice.payments.length === 0 ? (
                <p className="text-[13px] leading-[19px] text-text-muted">
                    {t('No payment has been recorded yet.')}
                </p>
            ) : (
                <ul className="flex flex-col">
                    {invoice.payments.map((payment) => (
                        <li
                            key={payment.id}
                            className="flex min-h-11 shrink-0 flex-wrap items-center gap-x-4 gap-y-1 border-b border-solid border-border py-2 last:border-b-0"
                        >
                            <span className="w-full shrink-0 font-mono text-[13px] leading-4 text-text-muted sm:w-24">
                                {dayMonth(payment.on, false)}
                            </span>
                            <span className="min-w-0 flex-1 basis-40 text-[14px] leading-[18px] text-text">
                                {payment.method}
                                {payment.reference
                                    ? t(' · ref :reference', {
                                          reference: payment.reference,
                                      })
                                    : ''}
                                {payment.by ? ` · ${payment.by}` : ''}
                            </span>
                            <span className="shrink-0 text-right font-mono text-[14px] leading-[18px] text-text sm:w-[120px]">
                                {figure(payment.amount)}
                            </span>
                            <Link
                                href={receipt.url(payment.id)}
                                className="w-full shrink-0 text-[13px] leading-4 font-medium text-primary hover:underline sm:w-[130px] sm:text-right"
                            >
                                {t('Receipt')} {payment.receipt ?? ''}
                            </Link>
                        </li>
                    ))}
                </ul>
            )}
        </section>
    );
}
