import { t } from '../../../lib/i18n';
import { DateInput } from '../../date-input';
import { fieldLabelClass, Select } from '../../structure/ui';
import { inputClass, type TimetableChanges } from './model';

/** The teacher or class, and the day the change is for. */
export function ChangeFilters({ changes }: { changes: TimetableChanges }) {
    const {
        props,
        mode,
        date,
        termStarts,
        termEnds,
        setFirst,
        setSecond,
        visit,
    } = changes;

    return (
        <div className="flex flex-col gap-4 sm:flex-row">
            {mode === 'cover' ? (
                <div
                    className={`flex min-w-0 flex-1 flex-col gap-[6px] ${fieldLabelClass}`}
                >
                    {t('Teacher who is away')}
                    <Select
                        value={props.teacher ?? ''}
                        onChange={(v) => visit({ teacher: v })}
                        placeholder={t('Choose a teacher')}
                        options={(props.teachers ?? []).map((teacher) => ({
                            value: teacher.id,
                            label: teacher.name,
                        }))}
                    />
                </div>
            ) : (
                <div
                    className={`flex min-w-0 flex-1 flex-col gap-[6px] ${fieldLabelClass}`}
                >
                    {t('Class')}
                    <Select
                        value={props.class ?? ''}
                        onChange={(v) => {
                            setFirst('');
                            setSecond('');
                            visit({ class: v });
                        }}
                        placeholder={t('Choose a class')}
                        options={(props.classes ?? []).map((option) => ({
                            value: option.id,
                            label: option.name,
                        }))}
                    />
                </div>
            )}
            <label
                className={`flex shrink-0 flex-col gap-[6px] sm:w-[200px] ${fieldLabelClass}`}
            >
                {t('Day')}
                <DateInput
                    value={date}
                    min={termStarts}
                    max={termEnds}
                    onChange={(iso) => iso && visit({ date: iso })}
                />
            </label>
        </div>
    );
}
