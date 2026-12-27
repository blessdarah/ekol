import { useEffect, useRef, useState } from 'react';
import {
    fieldInputClass,
    outlineButtonClass,
    RemoveIcon,
    solidButtonClass,
} from '../structure/ui';
import { t } from '../../lib/i18n';
import { DateInput } from '../date-input';
import { type TemplateProp, type YearProp, linkClass, ordinal } from './shared';

/** One line of the schedule; the header and every row share these columns. */
const rowClass =
    'grid grid-cols-[32px_minmax(0,1fr)_88px_28px] items-center gap-x-2 sm:grid-cols-[72px_minmax(0,1fr)_104px_28px] sm:gap-x-3';

function roundPercent(value: number): number {
    return Math.round(value * 100) / 100;
}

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
 * Full installment management dialog. Lets the user view, add, remove,
 * and edit all installments (percentages and due dates). Changes are
 * drafted locally; nothing is saved until "Save" is clicked.
 */
export function InstallmentsDialog({
    year,
    rows,
    onSave,
    onClose,
}: {
    year: YearProp | null;
    rows: TemplateProp[];
    onSave: (next: TemplateProp[]) => void;
    onClose: () => void;
}) {
    const [draft, setDraft] = useState<TemplateProp[]>(() =>
        rows.map((row) => ({ ...row })),
    );
    const dialog = useRef<HTMLDivElement>(null);
    const close = useRef(onClose);
    const total = roundPercent(
        draft.reduce((sum, row) => sum + Number(row.percent || 0), 0),
    );
    const balanced = draft.length > 0 && Math.abs(total - 100) < 0.01;

    useEffect(() => {
        close.current = onClose;
    }, [onClose]);

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            // An open calendar takes Escape for itself; the draft stays.
            const calendarOpen = dialog.current?.querySelector(
                '[aria-haspopup="dialog"][aria-expanded="true"]',
            );

            if (event.key === 'Escape' && !calendarOpen) {
                close.current();
            }
        };
        document.addEventListener('keydown', escape);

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

    function addRow() {
        setDraft((current) => {
            const count = current.length + 1;
            const split = evenSplit(count);

            return [
                ...current.map((row, index) => ({
                    ...row,
                    percent: split[index],
                })),
                { seq: count, percent: split[count - 1], due_on: null },
            ];
        });
    }

    /** The removed share goes to the installment before it, or the new first. */
    function removeRow(index: number) {
        setDraft((current) => {
            if (current.length <= 1) {
                return current;
            }

            const removed = current[index];
            const heir = Math.max(0, index - 1);

            return current
                .filter((_, i) => i !== index)
                .map((row, i) => ({
                    ...row,
                    seq: i + 1,
                    percent:
                        i === heir
                            ? roundPercent(
                                  Number(row.percent || 0) +
                                      Number(removed.percent || 0),
                              )
                            : row.percent,
                }));
        });
    }

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Manage fee installments')}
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
                <div className="flex shrink-0 flex-col gap-1 px-4 pt-6 pb-5 sm:px-6">
                    <h2 className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text">
                        {t('Manage fee installments')}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {t(
                            'Set the share of the fees each installment collects. They must total 100%.',
                        )}
                    </p>
                </div>

                {draft.length === 0 ? (
                    <div className="mx-4 mb-5 flex flex-col items-start gap-3 rounded-md bg-surface p-4 sm:mx-6">
                        <div className="flex flex-col gap-1">
                            <p className="text-[14px] leading-[18px] font-semibold text-text">
                                {t('No installments set')}
                            </p>
                            {year && (
                                <p className="text-[13px] leading-[19px] text-text-muted">
                                    {t(
                                        ':label has no installments, so each invoice is one amount due the day it is issued.',
                                        { label: year.label },
                                    )}
                                </p>
                            )}
                        </div>
                        <button
                            type="button"
                            onClick={addRow}
                            className={outlineButtonClass}
                        >
                            {t('Add installment')}
                        </button>
                    </div>
                ) : (
                    <>
                        <div className="flex min-h-0 flex-col gap-2 overflow-y-auto px-4 pb-4 sm:px-6">
                            <div
                                aria-hidden="true"
                                className={`${rowClass} text-[12px] leading-4 text-text-muted`}
                            >
                                <span className="invisible sm:visible">
                                    {t('Installment')}
                                </span>
                                <span>{t('Due on')}</span>
                                <span className="text-right whitespace-nowrap">
                                    {t('Share of fees')}
                                </span>
                            </div>
                            {draft.map((row, index) => (
                                <div key={row.seq} className={rowClass}>
                                    <span className="text-[14px] leading-[18px] font-medium text-text">
                                        {ordinal(row.seq)}
                                    </span>
                                    <DateInput
                                        aria-label={t(
                                            ':seq installment due date',
                                            { seq: ordinal(row.seq) },
                                        )}
                                        value={row.due_on ?? ''}
                                        min={year?.starts_on}
                                        max={year?.ends_on}
                                        placeholder={t('No date')}
                                        onChange={(iso) =>
                                            setRow(index, {
                                                due_on: iso || null,
                                            })
                                        }
                                    />
                                    <span className="relative">
                                        <input
                                            type="text"
                                            inputMode="decimal"
                                            aria-label={t(
                                                ':seq installment percent',
                                                { seq: ordinal(row.seq) },
                                            )}
                                            value={row.percent}
                                            onChange={(e) =>
                                                setRow(index, {
                                                    percent:
                                                        e.target.value.replace(
                                                            /[^\d.]/g,
                                                            '',
                                                        ),
                                                })
                                            }
                                            className={`${fieldInputClass} pr-8 text-right tabular-nums`}
                                        />
                                        <span
                                            aria-hidden="true"
                                            className="pointer-events-none absolute inset-y-0 right-3 flex items-center text-[14px] text-text-muted"
                                        >
                                            %
                                        </span>
                                    </span>
                                    {draft.length > 1 && (
                                        <button
                                            type="button"
                                            aria-label={t(
                                                'Remove the :seq installment',
                                                { seq: ordinal(row.seq) },
                                            )}
                                            onClick={() => removeRow(index)}
                                            className="flex h-10 w-7 items-center justify-center rounded-md hover:bg-surface focus-visible:outline-2 focus-visible:outline-primary"
                                        >
                                            <RemoveIcon tone="var(--color-text-muted)" />
                                        </button>
                                    )}
                                </div>
                            ))}
                            <div className="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 pt-2">
                                <button
                                    type="button"
                                    disabled={draft.length >= 12}
                                    onClick={addRow}
                                    className={`${linkClass} disabled:no-underline disabled:opacity-40`}
                                >
                                    + {t('Add installment')}
                                </button>
                                {draft.length > 1 && (
                                    <button
                                        type="button"
                                        onClick={splitEvenly}
                                        className={linkClass}
                                    >
                                        {t('Split evenly')}
                                    </button>
                                )}
                            </div>
                        </div>
                        <div
                            role="status"
                            className="flex shrink-0 flex-col gap-1 border-t border-solid border-border px-4 py-3 sm:px-6"
                        >
                            <div
                                className={`${rowClass} text-[16px] leading-5 font-semibold ${balanced ? 'text-text' : 'text-danger'}`}
                            >
                                <span className="col-span-2 text-[14px]">
                                    {t('Total')}
                                </span>
                                <span className="pr-3 text-right tabular-nums">
                                    {total}%
                                </span>
                            </div>
                            {!balanced && (
                                <p className="text-[13px] leading-[18px] text-danger">
                                    {total < 100
                                        ? t(
                                              ':percent% still to assign. The total must be 100%.',
                                              {
                                                  percent: roundPercent(
                                                      100 - total,
                                                  ),
                                              },
                                          )
                                        : t(
                                              ':percent% too much. The total must be 100%.',
                                              {
                                                  percent: roundPercent(
                                                      total - 100,
                                                  ),
                                              },
                                          )}
                                </p>
                            )}
                        </div>
                    </>
                )}

                <div className="flex shrink-0 justify-end gap-2 border-t border-solid border-border bg-surface px-4 py-4 sm:px-6">
                    <button
                        type="button"
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Cancel')}
                    </button>
                    <button
                        type="button"
                        disabled={!balanced}
                        onClick={() => onSave(draft)}
                        className={solidButtonClass}
                    >
                        {t('Save')}
                    </button>
                </div>
            </div>
        </div>
    );
}
