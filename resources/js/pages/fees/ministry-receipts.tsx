import { Head, Link } from '@inertiajs/react';
import { student } from '@/actions/App/Http/Controllers/FeePaymentController';
import { index } from '@/actions/App/Http/Controllers/MinistryReceiptController';
import { index as mobileMoney } from '@/actions/App/Http/Controllers/MobilePaymentController';
import type { MinistryReceiptRow } from '../../components/fees/ministry/model';
import { ReceiptItem } from '../../components/fees/ministry/receipt-item';
import { FeesHeader, figure } from '../../components/fees/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface MinistryReceiptsProps {
    currency: string;
    portalUrl: string;
    counts: { to_check: number; extra: number };
    confirmedTotal: number;
    show: string;
    hasMobilePayments: boolean;
    receipts: {
        rows: (MinistryReceiptRow & {
            student: { id: string; name: string; matricule: string } | null;
        })[];
        page: number;
        lastPage: number;
    };
}

const EMPTY: Record<string, string> = {
    to_check:
        'No receipt is waiting to be checked. Record one from a student’s fees.',
    confirmed: 'No receipt has been confirmed yet.',
    refused: 'No receipt has been refused.',
    extra: 'No receipt was for more than the ministry was owed.',
};

function MinistryReceipts({
    currency,
    portalUrl,
    counts,
    confirmedTotal,
    show,
    hasMobilePayments,
    receipts,
}: MinistryReceiptsProps) {
    const filters = [
        { key: 'to_check', label: t('To check'), count: counts.to_check },
        { key: 'confirmed', label: t('Confirmed'), count: 0 },
        { key: 'refused', label: t('Refused'), count: 0 },
        { key: 'extra', label: t('Paid too much'), count: counts.extra },
    ];
    const pageUrl = (page: number) =>
        index.url({ query: { show, page: String(page) } });

    return (
        <div className="flex flex-col gap-5">
            <Head title={t('Ministry receipts')} />
            <FeesHeader
                active="ministry"
                trail={[{ label: t('Ministry receipts') }]}
                title={t('Ministry receipts')}
                meta={t(
                    'payments made on cartescolaire.cm, counted once you have found them there',
                )}
            />

            <nav
                aria-label={t('Show receipts')}
                className="flex flex-wrap gap-2"
            >
                {filters.map((filter) => {
                    const active = filter.key === show;

                    return (
                        <Link
                            key={filter.key}
                            href={index.url({ query: { show: filter.key } })}
                            aria-current={active ? 'page' : undefined}
                            className={`flex h-8 items-center gap-[6px] rounded-full border border-solid px-[14px] text-[13px] leading-4 ${
                                active
                                    ? 'border-primary bg-primary-tint font-semibold text-primary'
                                    : 'border-border font-medium text-text hover:bg-surface'
                            }`}
                        >
                            {filter.label}
                            {filter.count > 0 && (
                                <span className="font-mono text-[12px]">
                                    {filter.count}
                                </span>
                            )}
                        </Link>
                    );
                })}
            </nav>

            {show === 'confirmed' && confirmedTotal > 0 && (
                <p className="text-[13px] leading-[19px] text-text-muted">
                    {t(':amount confirmed in all.', {
                        amount: `${figure(confirmedTotal)} ${currency}`,
                    })}
                </p>
            )}

            {receipts.rows.length === 0 ? (
                <p className="rounded-md bg-surface p-4 text-[13px] leading-[19px] text-text">
                    {t(EMPTY[show] ?? EMPTY.to_check)}
                </p>
            ) : (
                <ul className="flex flex-col border-t border-solid border-border">
                    {receipts.rows.map((row) => (
                        <ReceiptItem
                            key={row.id}
                            row={row}
                            currency={currency}
                            portalUrl={portalUrl}
                            heading={
                                row.student && (
                                    <p className="flex flex-wrap items-baseline gap-x-3">
                                        <Link
                                            href={student.url(row.student.id)}
                                            className="text-[15px] leading-5 font-semibold text-text hover:underline"
                                        >
                                            {row.student.name}
                                        </Link>
                                        <span className="font-mono text-[12px] text-text-muted">
                                            {row.student.matricule}
                                        </span>
                                    </p>
                                )
                            }
                        />
                    ))}
                </ul>
            )}

            {receipts.lastPage > 1 && (
                <div className="flex items-center gap-3 text-[13px]">
                    {receipts.page > 1 && (
                        <Link
                            href={pageUrl(receipts.page - 1)}
                            className="font-medium text-primary hover:underline"
                        >
                            {t('← Previous')}
                        </Link>
                    )}
                    <span className="font-mono text-[12px] text-text-muted">
                        {receipts.page} / {receipts.lastPage}
                    </span>
                    {receipts.page < receipts.lastPage && (
                        <Link
                            href={pageUrl(receipts.page + 1)}
                            className="font-medium text-primary hover:underline"
                        >
                            {t('Next →')}
                        </Link>
                    )}
                </div>
            )}

            {hasMobilePayments && (
                <Link
                    href={mobileMoney.url()}
                    className="self-start text-[13px] leading-4 font-medium text-primary hover:underline"
                >
                    {t('Past mobile money payments')}
                </Link>
            )}
        </div>
    );
}

export default withAppShell(MinistryReceipts);
