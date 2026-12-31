import {
    ErrorText,
    RemoveIcon,
    Select,
    fieldLabelClass,
} from '../../structure/ui';
import { WEEKDAYS, linkClass, quietActionClass } from '../ui';
import { t } from '../../../lib/i18n';
import { type Block, type RoomPanelModel } from './model';

/** The periods a room is closed, and blocking another. */
export function RoomBlocks({ panel }: { panel: RoomPanelModel }) {
    const { periods, data, setData, errors, days, draft, setDraft, addBlock } =
        panel;
    const order = (block: Block) =>
        block.weekday * 100 +
        periods.findIndex((period) => period.id === block.period_id);
    const blocks = [...data.unavailable].sort((a, b) => order(a) - order(b));

    return (
        <div className="flex flex-col gap-2">
            <p className={fieldLabelClass}>{t('Not available')}</p>
            {blocks.length > 0 ? (
                <ul className="flex flex-col rounded-md border border-solid border-border">
                    {blocks.map((block) => {
                        const time = `${t(WEEKDAYS[block.weekday])} ${
                            periods.find(
                                (period) => period.id === block.period_id,
                            )?.label ?? t('period')
                        }`;

                        return (
                            <li
                                key={`${block.weekday}-${block.period_id}`}
                                className="flex min-h-10 items-center gap-3 border-b border-solid border-border py-1 pr-1 pl-3 last:border-b-0"
                            >
                                <span className="w-[72px] shrink-0 text-[13px] leading-4 font-medium text-text">
                                    {time}
                                </span>
                                <span className="min-w-0 flex-1 truncate text-[13px] leading-4 text-text-muted">
                                    {block.reason}
                                </span>
                                <button
                                    type="button"
                                    aria-label={`${t('Remove this block')}: ${time}`}
                                    onClick={() =>
                                        setData(
                                            'unavailable',
                                            data.unavailable.filter(
                                                (other) => other !== block,
                                            ),
                                        )
                                    }
                                    className="flex size-8 shrink-0 items-center justify-center rounded-md hover:bg-surface focus-visible:outline-2 focus-visible:outline-primary"
                                >
                                    <RemoveIcon tone="var(--color-text-muted)" />
                                </button>
                            </li>
                        );
                    })}
                </ul>
            ) : (
                <p className="text-[13px] leading-[19px] text-text-muted">
                    {t('Open every period.')}
                </p>
            )}
            {draft.open ? (
                <div className="flex flex-wrap items-center gap-2 rounded-md bg-surface p-3">
                    <Select
                        label={t('Day')}
                        value={String(draft.weekday)}
                        onChange={(v) =>
                            setDraft({ ...draft, weekday: Number(v) })
                        }
                        options={days.map((day) => ({
                            value: String(day.index),
                            label: day.label,
                        }))}
                        size="compact"
                        searchable={false}
                        className="h-9"
                    />
                    <Select
                        label={t('Period')}
                        value={draft.period_id}
                        onChange={(v) => setDraft({ ...draft, period_id: v })}
                        options={periods.map((period) => ({
                            value: period.id,
                            label: t(period.label),
                        }))}
                        size="compact"
                        searchable={false}
                        className="h-9"
                    />
                    <input
                        type="text"
                        aria-label={t('Reason')}
                        maxLength={100}
                        value={draft.reason}
                        onChange={(e) =>
                            setDraft({ ...draft, reason: e.target.value })
                        }
                        onKeyDown={(event) => {
                            // Enter adds the block; it must not save the room.
                            if (event.key === 'Enter') {
                                event.preventDefault();
                                addBlock();
                            }
                        }}
                        placeholder={t('Reason, such as cleaning')}
                        className="h-9 min-w-[180px] flex-1 rounded-md border border-solid border-border bg-white px-[10px] text-[14px] font-normal text-text outline-none focus:border-primary"
                    />
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            onClick={addBlock}
                            className={quietActionClass}
                        >
                            {t('Add')}
                        </button>
                        <button
                            type="button"
                            onClick={() => setDraft({ ...draft, open: false })}
                            className="text-[13px] leading-4 text-text-muted hover:underline"
                        >
                            {t('Cancel')}
                        </button>
                    </div>
                </div>
            ) : (
                periods.length > 0 && (
                    <button
                        type="button"
                        onClick={() => setDraft({ ...draft, open: true })}
                        className={`self-start py-1 ${linkClass}`}
                    >
                        + {t('Block a period')}
                    </button>
                )
            )}
            <ErrorText message={errors.unavailable} />
        </div>
    );
}
