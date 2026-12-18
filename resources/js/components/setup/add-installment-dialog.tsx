import { useEffect, useRef, useState } from 'react';
import {
    fieldInputClass,
    outlineButtonClass,
    solidButtonClass,
} from '../structure/ui';
import { t } from '../../lib/i18n';
import {
    type TemplateProp,
    type YearProp,
    dateInputClass,
    ordinal,
} from './shared';

/**
 * Whole-number percentages that add up to 100, the remainder going to
 * the earliest installments: 3 installments split as 34, 33, 33.
 */
function evenSplit(count: number): number[] {
    const base = Math.floor(100 / count);
    const remainder = 100 - base * count;

    return Array.from({ length: count }, (_, index) =>
        index < remainder ? base + 1 : base,
    );
}

/**
 * Add one installment and decide, in the same place, how the fees are
 * split across all of them. Starts from an even split; nothing is saved
 * until the percentages total 100.
 */
export function AddInstallmentDialog({
    year,
    rows,
    onAdd,
    onClose,
}: {
    year: YearProp | null;
    rows: TemplateProp[];
    onAdd: (next: TemplateProp[]) => void;
    onClose: () => void;
}) {
    const seq = rows.length + 1;
    const [draft, setDraft] = useState<TemplateProp[]>(() => {
        const split = evenSplit(seq);

        return [
            ...rows.map((row, index) => ({ ...row, percent: split[index] })),
            { seq, percent: split[seq - 1], due_on: null },
        ];
    });
    const dialog = useRef<HTMLDivElement>(null);
    const close = useRef(onClose);
    const total =
        Math.round(
            draft.reduce((sum, row) => sum + Number(row.percent || 0), 0) * 100,
        ) / 100;
    const balanced = Math.abs(total - 100) < 0.01;
    const added = draft[draft.length - 1];

    useEffect(() => {
        close.current = onClose;
    }, [onClose]);

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                close.current();
            }
        };
        document.addEventListener('keydown', escape);
        dialog.current
            ?.querySelector<HTMLInputElement>('input[data-new-percent]')
            ?.focus();

        return () => document.removeEventListener('keydown', escape);
    }, []);

    function setRow(index: number, patch: Partial<TemplateProp>) {
        setDraft((current) =>
            current.map((row, i) => (i === index ? { ...row, ...patch } : row)),
        );
    }

    function splitEvenly() {
        const split = evenSplit(draft.length);
        setDraft((current) =>
            current.map((row, index) => ({ ...row, percent: split[index] })),
        );
    }

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Add the :seq installment', { seq: ordinal(seq) })}
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div
                ref={dialog}
                className="flex max-h-[90vh] w-full max-w-[480px] flex-col overflow-hidden rounded-lg bg-white"
            >
                <div className="flex flex-col gap-1 px-6 pt-6 pb-4">
                    <h2 className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text">
                        {t('Add the :seq installment', { seq: ordinal(seq) })}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {t(
                            'Set the share of the fees each installment collects. We started from an even split; change any percentage. They must total 100%.',
                        )}
                    </p>
                </div>

                <div className="flex flex-col gap-2 overflow-y-auto px-6 pb-5">
                    {draft.map((row, index) => {
                        const isNew = index === draft.length - 1;

                        return (
                            <div
                                key={row.seq}
                                className={`flex items-center justify-between gap-3 rounded-md border border-solid px-[14px] py-3 ${
                                    isNew
                                        ? 'border-primary bg-primary/5'
                                        : 'border-border'
                                }`}
                            >
                                <div className="flex min-w-0 flex-col gap-1">
                                    <span className="flex items-center gap-2 text-[13px] leading-4 font-medium text-text">
                                        {ordinal(row.seq)}
                                        {isNew && (
                                            <span className="rounded-sm bg-primary px-[6px] py-[1px] text-[11px] leading-4 font-semibold text-white">
                                                {t('New')}
                                            </span>
                                        )}
                                    </span>
                                    {isNew ? (
                                        <label className="flex items-center gap-2 text-[12px] leading-4 text-text-muted">
                                            {t('Due on')}
                                            <input
                                                type="date"
                                                aria-label={t(
                                                    ':seq installment due date',
                                                    { seq: ordinal(row.seq) },
                                                )}
                                                value={row.due_on ?? ''}
                                                min={year?.starts_on}
                                                max={year?.ends_on}
                                                onChange={(e) =>
                                                    setRow(index, {
                                                        due_on:
                                                            e.target.value ||
                                                            null,
                                                    })
                                                }
                                                className={dateInputClass}
                                            />
                                        </label>
                                    ) : null}
                                </div>
                                <label className="flex shrink-0 items-center gap-1 font-mono text-[14px] leading-[18px] text-text">
                                    <input
                                        type="text"
                                        inputMode="decimal"
                                        data-new-percent={
                                            isNew ? true : undefined
                                        }
                                        aria-label={t(
                                            ':seq installment percent',
                                            { seq: ordinal(row.seq) },
                                        )}
                                        value={row.percent}
                                        onChange={(e) =>
                                            setRow(index, {
                                                percent: e.target.value.replace(
                                                    /[^\d.]/g,
                                                    '',
                                                ),
                                            })
                                        }
                                        className={`${fieldInputClass} h-9 w-[7ch] px-2 text-right font-mono text-[14px]`}
                                    />
                                    %
                                </label>
                            </div>
                        );
                    })}
                    <button
                        type="button"
                        onClick={splitEvenly}
                        className="self-start text-[13px] leading-4 font-medium text-primary hover:underline"
                    >
                        {t('Split evenly')}
                    </button>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-solid border-border bg-surface px-6 py-4">
                    <span
                        role="status"
                        className={`text-[13px] ${balanced ? 'text-text-muted' : 'text-danger'}`}
                    >
                        {balanced
                            ? t('Total: 100%')
                            : t('Total: :total%. Must be 100%.', { total })}
                    </span>
                    <div className="flex gap-2">
                        <button
                            type="button"
                            onClick={onClose}
                            className={outlineButtonClass}
                        >
                            {t('Cancel')}
                        </button>
                        <button
                            type="button"
                            disabled={
                                !balanced || Number(added.percent || 0) <= 0
                            }
                            onClick={() => onAdd(draft)}
                            className={solidButtonClass}
                        >
                            {t('Add installment')}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    );
}
