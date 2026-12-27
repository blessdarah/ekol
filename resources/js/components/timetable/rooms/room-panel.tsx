import { useState } from 'react';
import {
    ErrorText,
    Select,
    fieldInputClass,
    fieldLabelClass,
} from '../../structure/ui';
import { amberText, primaryActionClass, quietActionClass } from '../ui';
import { t } from '../../../lib/i18n';
import { isNearlyFull, type RoomPanelProps, useRoomPanel } from './model';
import { RetireDialog } from './retire-dialog';
import { RoomBlocks } from './room-blocks';

/** The main content area for adding a room or editing the one picked. */
export function RoomPanel(props: RoomPanelProps) {
    const panel = useRoomPanel(props);
    const {
        room,
        slotsAWeek,
        kinds,
        data,
        setData,
        processing,
        isDirty,
        errors,
        kind,
        submit,
    } = panel;
    const [retiring, setRetiring] = useState(false);
    const nearlyFull = room !== null && isNearlyFull(room.booked, slotsAWeek);

    return (
        <>
            <form
                onSubmit={(event) => {
                    event.preventDefault();
                    submit();
                }}
                className="flex max-w-[640px] flex-col gap-6"
            >
                <div className="flex flex-col gap-1">
                    <div className="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <h2 className="min-w-0 font-display text-[22px] leading-7 font-bold tracking-[-0.02em] break-words text-text">
                            {room ? room.code : t('New room')}
                        </h2>
                        {nearlyFull && (
                            <span
                                className={`flex h-[22px] items-center rounded-full bg-warning-tint px-2 text-[12px] leading-4 font-medium ${amberText}`}
                            >
                                {t('Nearly full')}
                            </span>
                        )}
                    </div>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {room
                            ? [
                                  t(kind?.label),
                                  t(':count seats', { count: room.capacity }),
                                  room.home &&
                                      t('Home room of :class', {
                                          class: room.home,
                                      }),
                              ]
                                  .filter(Boolean)
                                  .join(' · ')
                            : t(
                                  'A new room can be booked the next time you generate.',
                              )}
                    </p>
                    {nearlyFull && (
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {t(
                                'Booked for :booked of :total periods a week, which leaves little room to move lessons.',
                                { booked: room.booked, total: slotsAWeek },
                            )}
                        </p>
                    )}
                </div>

                <div className="grid grid-cols-[minmax(0,1fr)_96px] items-start gap-x-3 gap-y-4 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_96px]">
                    <label
                        className={`col-span-2 flex flex-col gap-[6px] sm:col-span-1 ${fieldLabelClass}`}
                    >
                        {t('Name')}
                        <input
                            type="text"
                            maxLength={20}
                            value={data.code}
                            onChange={(e) => setData('code', e.target.value)}
                            className={fieldInputClass}
                        />
                        <ErrorText message={errors.code} />
                    </label>
                    <div
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('Type')}
                        <Select
                            label={t('Type')}
                            value={data.kind}
                            onChange={(v) => setData('kind', v)}
                            options={kinds.map((option) => ({
                                value: option.value,
                                label: t(option.label),
                            }))}
                        />
                        <ErrorText message={errors.kind} />
                    </div>
                    <label
                        className={`flex flex-col gap-[6px] ${fieldLabelClass}`}
                    >
                        {t('Seats')}
                        <input
                            type="number"
                            min={1}
                            max={1000}
                            value={data.capacity}
                            onChange={(e) =>
                                setData('capacity', e.target.value)
                            }
                            className={fieldInputClass}
                        />
                    </label>
                    {errors.capacity && (
                        <div className="col-span-full -mt-2">
                            <ErrorText message={errors.capacity} />
                        </div>
                    )}
                </div>

                <RoomBlocks panel={panel} />

                <div className="flex flex-wrap items-center gap-x-4 gap-y-3 border-t border-solid border-border pt-4">
                    <button
                        type="submit"
                        disabled={processing}
                        className={primaryActionClass}
                    >
                        {room ? t('Save room') : t('Add room')}
                    </button>
                    {!room && (
                        <button
                            type="button"
                            onClick={props.onCancel}
                            className={quietActionClass}
                        >
                            {t('Cancel')}
                        </button>
                    )}
                    {room && isDirty && (
                        <span
                            role="status"
                            className="text-[13px] leading-4 text-text-muted"
                        >
                            {t('Unsaved changes')}
                        </span>
                    )}
                    {room && (
                        <button
                            type="button"
                            onClick={() => setRetiring(true)}
                            className="ml-auto text-[13px] leading-4 font-medium text-danger hover:underline"
                        >
                            {t('Retire room')}
                        </button>
                    )}
                </div>
            </form>
            {room && retiring && (
                <RetireDialog room={room} onClose={() => setRetiring(false)} />
            )}
        </>
    );
}
