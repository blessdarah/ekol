import { t } from '../../../lib/i18n';
import { fieldLabelClass, Select } from '../../structure/ui';
import { shortDate } from '../../students/ui';
import { TickBox } from '../ui';
import { type TimetableChanges } from './model';

/** The lessons to swap, or the lesson and its new room. */
export function ClassChange({ changes }: { changes: TimetableChanges }) {
    const {
        props,
        mode,
        date,
        slots,
        first,
        setFirst,
        second,
        setSecond,
        room,
        setRoom,
        wholeWeek,
        setWholeWeek,
    } = changes;

    return (
        <div className="flex flex-col gap-4">
            {slots.length === 0 ? (
                <p className="rounded-md bg-surface p-4 text-[13px] leading-[19px] text-text">
                    {(props.slots ?? []).length === 0
                        ? t('This class has no lessons on the live timetable.')
                        : t(
                              'This class has no lessons that day. Choose another day, or change the whole week.',
                          )}
                </p>
            ) : (
                <div className="flex flex-col gap-4 sm:flex-row">
                    <div
                        className={`flex min-w-0 flex-1 flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {mode === 'swap' ? t('First lesson') : t('Lesson')}
                        <Select
                            value={first}
                            onChange={setFirst}
                            placeholder={t('Choose a lesson')}
                            options={slots.map((slot) => ({
                                value: slot.id,
                                label:
                                    t(slot.label) +
                                    (mode === 'room'
                                        ? ` · ${slot.room ?? t('no room')}`
                                        : ''),
                            }))}
                        />
                    </div>
                    {mode === 'swap' ? (
                        <div
                            className={`flex min-w-0 flex-1 flex-col gap-[6px] ${fieldLabelClass}`}
                        >
                            {t('Swap with')}
                            <Select
                                value={second}
                                onChange={setSecond}
                                placeholder={t('Choose a lesson')}
                                options={slots
                                    .filter((slot) => slot.id !== first)
                                    .map((slot) => ({
                                        value: slot.id,
                                        label: t(slot.label),
                                    }))}
                            />
                        </div>
                    ) : (
                        <div
                            className={`flex min-w-0 flex-1 flex-col gap-[6px] ${fieldLabelClass}`}
                        >
                            {t('New room')}
                            <Select
                                value={room}
                                onChange={setRoom}
                                placeholder={t('Choose a room')}
                                options={(props.rooms ?? [])
                                    .filter(
                                        (option) =>
                                            option.id !==
                                            slots.find(
                                                (slot) => slot.id === first,
                                            )?.room_id,
                                    )
                                    .map((option) => ({
                                        value: option.id,
                                        label: option.code,
                                    }))}
                            />
                        </div>
                    )}
                </div>
            )}
            <TickBox checked={wholeWeek} onChange={setWholeWeek}>
                {t('For the whole week of :date, not only that day', {
                    date: shortDate(date),
                })}
            </TickBox>
        </div>
    );
}
