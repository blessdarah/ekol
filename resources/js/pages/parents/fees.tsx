import { Head, Link } from '@inertiajs/react';
import { home } from '@/actions/App/Http/Controllers/ParentController';
import { receipt } from '@/actions/App/Http/Controllers/ParentFeeController';
import type {
    FeeSide,
    InstallmentRow,
} from '../../components/fees/student/model';
import { StatePill, dayMonth } from '../../components/fees/ui';
import {
    ChildSummary,
    PayHeading,
    PayShell,
    francs,
    payButtonClass,
    type ChildCard,
    type Issuer,
} from '../../components/pay/ui';
import { useT } from '../../lib/i18n';

interface ParentFeesProps {
    issuer: Issuer;
    student: ChildCard;
    payUrl: string;
    fees: {
        year: string | null;
        due: number;
        paid: number;
        balance: number;
        overdue: number;
        school: FeeSide;
        ministry: FeeSide;
        installments: InstallmentRow[];
        items: {
            name: string;
            ministry: boolean;
            amount: number;
            paid: number;
            balance: number;
        }[];
    } | null;
    payments: {
        id: string;
        on: string;
        method: string;
        amount: number;
        receipt: string | null;
    }[];
    waiting: { id: string; reference: string; amount: number }[];
}

const cardClass =
    'flex flex-col gap-3 rounded-xl border border-solid border-border bg-white px-4 py-4';
const titleClass = 'text-[16px] leading-5 font-semibold';
const noteClass = 'text-[14px] leading-5 text-text-muted';

/** What is owed on one side of the bill, item by item. */
function Items({
    items,
}: {
    items: NonNullable<ParentFeesProps['fees']>['items'];
}) {
    const t = useT();

    return (
        <ul className="flex flex-col gap-2">
            {items.map((item) => (
                <li
                    key={item.name}
                    className="flex items-baseline justify-between gap-3 text-[14px] leading-5"
                >
                    <span className="min-w-0">{item.name}</span>
                    <span
                        className={`shrink-0 text-right font-mono text-[13px] ${item.balance > 0 ? 'text-text' : 'text-success'}`}
                    >
                        {item.balance > 0
                            ? t(':amount left', {
                                  amount: francs(item.balance),
                              })
                            : t('Paid')}
                    </span>
                </li>
            ))}
        </ul>
    );
}

export default function ParentFees({
    issuer,
    student,
    payUrl,
    fees,
    payments,
    waiting,
}: ParentFeesProps) {
    const t = useT();
    const atSchool = fees?.items.filter((item) => !item.ministry) ?? [];
    const atMinistry = fees?.items.filter((item) => item.ministry) ?? [];

    return (
        <PayShell issuer={issuer} back={home.url()}>
            <Head title={`${t('School fees')} — ${student.name}`} />
            <ChildSummary student={student} />

            {!fees ? (
                <PayHeading
                    title={t('School fees')}
                    sub={t('The school has not billed this year’s fees yet.')}
                />
            ) : (
                <>
                    <PayHeading
                        title={
                            fees.balance > 0
                                ? t(':amount left to pay', {
                                      amount: francs(fees.balance),
                                  })
                                : t('Nothing is owed')
                        }
                        sub={[
                            t(':paid paid of :due', {
                                paid: francs(fees.paid),
                                due: francs(fees.due),
                            }),
                            fees.year,
                        ]
                            .filter(Boolean)
                            .join(' · ')}
                    />
                    {fees.overdue > 0 && (
                        <p className="-mt-3 text-[14px] leading-5 font-medium text-danger">
                            {t(':amount overdue', {
                                amount: francs(fees.overdue),
                            })}
                        </p>
                    )}

                    {atMinistry.length > 0 && (
                        <section className={cardClass}>
                            <h2 className={titleClass}>
                                {t('Fees for the ministry')}
                            </h2>
                            <Items items={atMinistry} />
                            {fees.ministry.balance > 0 && (
                                <>
                                    <p className={noteClass}>
                                        {t(
                                            'Pay on cartescolaire.cm with your child’s national matricule. Download the receipt after 48 hours and bring it to the school.',
                                        )}
                                    </p>
                                    <a
                                        href={payUrl}
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        className={payButtonClass}
                                    >
                                        {t('How to pay on cartescolaire.cm')}
                                    </a>
                                </>
                            )}
                            {waiting.map((row) => (
                                <p
                                    key={row.id}
                                    className="rounded-lg bg-surface px-3 py-2 text-[13px] leading-[18px]"
                                >
                                    {t(
                                        'The school is checking receipt :reference for :amount.',
                                        {
                                            reference: row.reference,
                                            amount: francs(row.amount),
                                        },
                                    )}
                                </p>
                            ))}
                        </section>
                    )}

                    {atSchool.length > 0 && (
                        <section className={cardClass}>
                            <h2 className={titleClass}>
                                {t('Fees for the school')}
                            </h2>
                            <Items items={atSchool} />
                            {fees.school.balance > 0 && (
                                <p className={noteClass}>
                                    {t(
                                        'Pay at the bursar’s office, in cash or through the school’s bank. Ask for a receipt each time.',
                                    )}
                                </p>
                            )}
                        </section>
                    )}

                    <section className="flex flex-col gap-2">
                        <h2 className={titleClass}>{t('Installments')}</h2>
                        <ul className="flex flex-col">
                            {fees.installments.map((row) => (
                                <li
                                    key={row.seq}
                                    className="flex items-center gap-3 border-b border-solid border-border py-3 last:border-b-0"
                                >
                                    <span className="flex min-w-0 flex-1 flex-col">
                                        <span className="text-[14px] leading-5 font-medium">
                                            {row.label}
                                        </span>
                                        <span className="text-[13px] leading-[18px] text-text-muted">
                                            {t('Due')} {dayMonth(row.due_on)}
                                        </span>
                                    </span>
                                    <span className="shrink-0 font-mono text-[13px]">
                                        {francs(row.amount)}
                                    </span>
                                    <StatePill state={row.state} />
                                </li>
                            ))}
                        </ul>
                    </section>
                </>
            )}

            {(fees || payments.length > 0) && (
                <section className="flex flex-col gap-2">
                    <h2 className={titleClass}>{t('Payments and receipts')}</h2>
                    {payments.length === 0 ? (
                        <p className={noteClass}>
                            {t('No payment has been recorded yet.')}
                        </p>
                    ) : (
                        <ul className="flex flex-col">
                            {payments.map((payment) => (
                                <li
                                    key={payment.id}
                                    className="border-b border-solid border-border last:border-b-0"
                                >
                                    <Link
                                        href={receipt.url(payment.id)}
                                        className="flex items-center gap-3 py-3 hover:text-primary"
                                    >
                                        <span className="flex min-w-0 flex-1 flex-col">
                                            <span className="text-[14px] leading-5 font-medium">
                                                {payment.receipt ??
                                                    t('Receipt')}
                                            </span>
                                            <span className="text-[13px] leading-[18px] text-text-muted">
                                                {dayMonth(payment.on)} ·{' '}
                                                {payment.method}
                                            </span>
                                        </span>
                                        <span className="shrink-0 font-mono text-[13px]">
                                            {francs(payment.amount)}
                                        </span>
                                        <span
                                            aria-hidden
                                            className="text-[16px] text-text-muted"
                                        >
                                            →
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            )}
        </PayShell>
    );
}
