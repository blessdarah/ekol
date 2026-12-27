import { Link, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { receipt as schoolReceipt } from '@/actions/App/Http/Controllers/FeePaymentController';
import {
    confirm,
    refuse,
    scan,
} from '@/actions/App/Http/Controllers/MinistryReceiptController';
import { t } from '../../../lib/i18n';
import {
    ErrorText,
    outlineButtonClass,
    solidButtonClass,
} from '../../structure/ui';
import { dayMonth, figure } from '../ui';
import { type MinistryReceiptRow, RECEIPT_STATES } from './model';

const linkClass = 'font-medium text-primary hover:underline';

/** A ministry receipt, and deciding on it while it is still to check. */
export function ReceiptItem({
    row,
    currency,
    portalUrl,
    heading,
}: {
    row: MinistryReceiptRow;
    currency: string;
    portalUrl: string;
    /** Whose receipt it is, on pages that list several students. */
    heading?: ReactNode;
}) {
    const [refusing, setRefusing] = useState(false);
    const accepting = useForm({});
    const refusal = useForm({ reason: '' });
    const state = RECEIPT_STATES[row.status];
    const errors = {
        ...accepting.errors,
        ...refusal.errors,
    } as Record<string, string | undefined>;
    const busy = accepting.processing || refusal.processing;

    return (
        <li className="flex flex-col gap-3 border-b border-solid border-border py-4 last:border-b-0">
            {heading}
            <div className="flex flex-wrap items-start justify-between gap-x-6 gap-y-2">
                <dl className="flex flex-wrap gap-x-8 gap-y-2 text-[13px] leading-[18px]">
                    <div>
                        <dt className="text-text-muted">{t('Payment ID')}</dt>
                        <dd className="font-mono break-all text-text">
                            {row.reference}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-text-muted">
                            {t('National matricule')}
                        </dt>
                        <dd className="font-mono break-all text-text">
                            {row.national_matricule}
                        </dd>
                    </div>
                    <div>
                        <dt className="text-text-muted">{t('Paid on')}</dt>
                        <dd className="text-text">{dayMonth(row.paid_on)}</dd>
                    </div>
                    <div>
                        <dt className="text-text-muted">{t('Amount')}</dt>
                        <dd className="font-mono text-text">
                            {figure(row.amount)} {currency}
                        </dd>
                    </div>
                </dl>
                <span
                    className={`flex h-6 shrink-0 items-center rounded-full px-[10px] text-[12px] leading-4 font-medium ${state.pill}`}
                >
                    {t(state.label)}
                </span>
            </div>

            <p className="flex flex-wrap gap-x-4 gap-y-1 text-[13px] leading-[18px] text-text-muted">
                {row.status === 'to_check' && row.recorded_by && (
                    <span>
                        {t('Recorded by :name', { name: row.recorded_by })}
                    </span>
                )}
                {row.status !== 'to_check' && row.checked_by && (
                    <span>
                        {t('Checked by :name', { name: row.checked_by })}
                    </span>
                )}
                {row.reason && <span className="text-text">{row.reason}</span>}
                {row.has_scan && (
                    <a
                        href={scan.url(row.id)}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={linkClass}
                    >
                        {t('Open the scan')}
                    </a>
                )}
                {row.receipt && (
                    <Link
                        href={schoolReceipt.url(row.receipt.id)}
                        className={linkClass}
                    >
                        {t('Receipt')} {row.receipt.no ?? ''}
                    </Link>
                )}
            </p>

            {row.extra !== null && (
                <p className="rounded-md bg-warning-tint px-3 py-2 text-[13px] leading-[18px] text-warning-text">
                    {t(
                        ':amount more than the ministry was owed. It is not counted on the bill.',
                        { amount: `${figure(row.extra)} ${currency}` },
                    )}
                </p>
            )}

            {row.status === 'to_check' && !refusing && (
                <div className="flex flex-wrap items-center gap-2">
                    <a
                        href={portalUrl}
                        target="_blank"
                        rel="noopener noreferrer"
                        className={outlineButtonClass}
                    >
                        {t('Look it up on the portal')}
                    </a>
                    <button
                        type="button"
                        disabled={busy}
                        onClick={() =>
                            accepting.post(confirm.url(row.id), {
                                preserveScroll: true,
                            })
                        }
                        className={solidButtonClass}
                    >
                        {t('Found, confirm it')}
                    </button>
                    <button
                        type="button"
                        disabled={busy}
                        onClick={() => setRefusing(true)}
                        className="flex h-9 items-center rounded-md px-3 text-[13px] leading-4 font-medium text-danger hover:bg-danger-tint"
                    >
                        {t('Not found or wrong')}
                    </button>
                </div>
            )}

            {row.status === 'to_check' && refusing && (
                <form
                    onSubmit={(event) => {
                        event.preventDefault();
                        refusal.post(refuse.url(row.id), {
                            preserveScroll: true,
                        });
                    }}
                    className="flex flex-col gap-2"
                >
                    <label className="flex max-w-[480px] flex-col gap-[6px] text-[13px] leading-4 font-medium text-text">
                        {t('What is wrong with it?')}
                        <input
                            type="text"
                            autoFocus
                            maxLength={150}
                            value={refusal.data.reason}
                            onChange={(event) =>
                                refusal.setData('reason', event.target.value)
                            }
                            className="h-9 rounded-md border border-solid border-border px-3 text-[14px] font-normal outline-none focus:border-primary"
                        />
                    </label>
                    <div className="flex gap-2">
                        <button
                            type="submit"
                            disabled={busy || !refusal.data.reason.trim()}
                            className={solidButtonClass}
                        >
                            {t('Refuse the receipt')}
                        </button>
                        <button
                            type="button"
                            onClick={() => setRefusing(false)}
                            className={outlineButtonClass}
                        >
                            {t('Cancel')}
                        </button>
                    </div>
                </form>
            )}
            <ErrorText message={errors.receipt ?? errors.reason} />
        </li>
    );
}
