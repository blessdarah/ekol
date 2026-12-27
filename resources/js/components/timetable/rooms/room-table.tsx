import { PlusIcon } from '../../structure/ui';
import { amberText, primaryActionClass } from '../ui';
import { t } from '../../../lib/i18n';
import { isNearlyFull, type RoomsModel } from './model';
import { RoomFilters } from './room-filters';

/** Compact sidebar list of rooms, with how much of the week each is booked. */
export function RoomTable({ rooms: model }: { rooms: RoomsModel }) {
    const { rooms, booking, shared, selected, shown, choose, adding, add } =
        model;

    if (rooms.length === 0) {
        return (
            <div className="flex shrink-0 flex-col items-start gap-3 self-start rounded-lg bg-surface p-4 lg:w-[260px]">
                <p className="text-[13px] leading-[19px] text-text">
                    {t(
                        'No rooms yet. Add the classrooms, laboratories and halls lessons are held in.',
                    )}
                </p>
                {!adding && (
                    <button
                        type="button"
                        onClick={add}
                        className={primaryActionClass}
                    >
                        <PlusIcon />
                        {t('Add a room')}
                    </button>
                )}
            </div>
        );
    }

    return (
        <div className="flex shrink-0 flex-col gap-3 lg:w-[260px]">
            <div className="flex items-center gap-2">
                <div className="min-w-0 flex-1">
                    <RoomFilters rooms={model} />
                </div>
                <button
                    type="button"
                    aria-label={t('Add a room')}
                    onClick={add}
                    className={`${primaryActionClass} shrink-0`}
                >
                    <PlusIcon />
                    {t('Add')}
                </button>
            </div>

            {booking && (
                <p className="text-[12px] leading-[18px] text-text-muted">
                    {booking === 'draft'
                        ? t('Periods booked a week in the draft timetable.')
                        : t('Periods booked a week in the live timetable.')}
                </p>
            )}

            {shown.length === 0 ? (
                <p className="rounded-lg bg-surface p-4 text-[13px] leading-[19px] text-text-muted">
                    {t('No rooms of this type.')}
                </p>
            ) : (
                <div className="flex flex-col gap-[2px] rounded-lg bg-surface p-[6px]">
                    {shown.map((room) => {
                        const active = selected?.id === room.id;
                        const kind = shared.kinds.find(
                            (option) => option.value === room.kind,
                        );

                        return (
                            <button
                                key={room.id}
                                type="button"
                                aria-pressed={active}
                                onClick={() => choose(room.id)}
                                className={`flex shrink-0 items-center gap-[10px] rounded-md px-[10px] py-2 text-left ${
                                    active
                                        ? 'bg-primary-tint'
                                        : 'hover:bg-white'
                                }`}
                            >
                                <span className="flex min-w-0 flex-1 flex-col gap-[2px]">
                                    <span
                                        className={`truncate text-[14px] leading-[18px] ${
                                            active
                                                ? 'font-semibold text-primary'
                                                : 'font-medium text-text'
                                        }`}
                                    >
                                        {room.code}
                                    </span>
                                    <span className="truncate text-[12px] leading-4 text-text-muted">
                                        {t(kind?.label)} ·{' '}
                                        {t(':count seats', {
                                            count: room.capacity,
                                        })}
                                    </span>
                                </span>
                                {booking && (
                                    <span
                                        className={`shrink-0 font-mono text-[12px] leading-4 ${
                                            isNearlyFull(
                                                room.booked,
                                                shared.slotsAWeek,
                                            )
                                                ? `font-semibold ${amberText}`
                                                : 'text-text-muted'
                                        }`}
                                    >
                                        {room.booked}/{shared.slotsAWeek}
                                    </span>
                                )}
                            </button>
                        );
                    })}
                </div>
            )}
        </div>
    );
}
