import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { destroy } from '@/actions/App/Http/Controllers/TimetableRoomController';
import { outlineButtonClass } from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { type RoomRow } from './model';

/** Asks before a room is taken off the list, and says what it affects. */
export function RetireDialog({
    room,
    onClose,
}: {
    room: RoomRow;
    onClose: () => void;
}) {
    const [busy, setBusy] = useState(false);

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        document.addEventListener('keydown', escape);

        return () => document.removeEventListener('keydown', escape);
    }, [onClose]);

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-labelledby="retire-title"
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div className="flex w-full max-w-[440px] flex-col gap-5 rounded-lg bg-white p-6">
                <div className="flex flex-col gap-2">
                    <h2
                        id="retire-title"
                        className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text"
                    >
                        {t('Retire :code?', { code: room.code })}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {t(
                            'Retiring a room takes it off the list. Draft lessons that were in it show with no room in Review.',
                        )}
                    </p>
                    {room.home && (
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {t(':class will have no home room.', {
                                class: room.home,
                            })}
                        </p>
                    )}
                </div>
                <div className="flex justify-end gap-2">
                    <button
                        type="button"
                        autoFocus
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Cancel')}
                    </button>
                    <button
                        type="button"
                        disabled={busy}
                        onClick={() =>
                            router.delete(destroy.url(room.id), {
                                onStart: () => setBusy(true),
                                onSuccess: onClose,
                                onFinish: () => setBusy(false),
                            })
                        }
                        className="flex h-9 items-center justify-center rounded-md bg-danger px-4 text-[13px] leading-4 font-semibold text-white hover:opacity-90 disabled:opacity-50"
                    >
                        {t('Retire room')}
                    </button>
                </div>
            </div>
        </div>
    );
}
