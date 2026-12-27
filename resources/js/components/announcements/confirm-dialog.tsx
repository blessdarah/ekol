import type { ReactNode } from 'react';
import { t } from '../../lib/i18n';
import { useEscape } from '../staff/pay/use-escape';
import { outlineButtonClass, solidButtonClass } from '../structure/ui';

/** One last question before something teachers will notice. */
export function ConfirmDialog({
    title,
    confirmLabel,
    danger = false,
    busy = false,
    onConfirm,
    onClose,
    children,
}: {
    title: string;
    confirmLabel: string;
    danger?: boolean;
    busy?: boolean;
    onConfirm: () => void;
    onClose: () => void;
    children: ReactNode;
}) {
    const dialog = useEscape(onClose);

    return (
        <div
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <form
                ref={dialog}
                role="dialog"
                aria-modal="true"
                aria-labelledby="confirm-title"
                onSubmit={(event) => {
                    event.preventDefault();
                    onConfirm();
                }}
                className="flex w-full max-w-[480px] flex-col rounded-lg bg-white"
            >
                <div className="flex flex-col gap-2 px-4 pt-6 pb-6 sm:px-6">
                    <h2
                        id="confirm-title"
                        className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text"
                    >
                        {title}
                    </h2>
                    <div className="text-[14px] leading-[21px] text-text">
                        {children}
                    </div>
                </div>
                <div className="flex justify-end gap-2 rounded-b-lg border-t border-solid border-border bg-surface px-4 py-4 sm:px-6">
                    <button
                        type="button"
                        autoFocus
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Go back')}
                    </button>
                    <button
                        type="submit"
                        disabled={busy}
                        className={
                            danger
                                ? 'flex h-9 items-center justify-center rounded-md bg-danger px-4 text-[13px] leading-4 font-semibold text-white disabled:opacity-50'
                                : solidButtonClass
                        }
                    >
                        {confirmLabel}
                    </button>
                </div>
            </form>
        </div>
    );
}
