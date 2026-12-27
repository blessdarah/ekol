import { Select } from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { weekDates, type Week } from '../ui';

/** Picking the week a sub-topic is taught in, or taking it out of the plan. */
export function WeekPicker({
    weeks,
    value,
    label,
    onPick,
}: {
    weeks: Week[];
    value: number | null;
    label: string;
    onPick: (week: number | null) => void;
}) {
    return (
        <Select
            label={label}
            value={value !== null ? String(value) : ''}
            onChange={(v) =>
                onPick(v === '' ? null : Number(v))
            }
            placeholder={
                value === null
                    ? t('Place in week…')
                    : t('Take out of the plan')
            }
            options={[
                ...(value !== null
                    ? [{ value: '', label: t('Take out of the plan') }]
                    : []),
                ...weeks.map((week) => ({
                    value: String(week.week),
                    label:
                        t('Week :week', { week: week.week }) +
                        ' · ' +
                        weekDates(week) +
                        (week.free ? ` · ${week.free}` : ''),
                })),
            ]}
            size="compact"
        />
    );
}
