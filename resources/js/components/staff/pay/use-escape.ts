import { useEffect, useRef, type RefObject } from 'react';

/**
 * Closes a dialog on Escape, unless a calendar or a list is open inside
 * it: that takes Escape for itself.
 */
export function useEscape(
    onClose: () => void,
): RefObject<HTMLFormElement | null> {
    const dialog = useRef<HTMLFormElement>(null);
    const close = useRef(onClose);

    useEffect(() => {
        close.current = onClose;
    }, [onClose]);

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            if (
                event.key === 'Escape' &&
                !dialog.current?.querySelector(
                    '[aria-haspopup][aria-expanded="true"]',
                )
            ) {
                close.current();
            }
        };
        document.addEventListener('keydown', escape, true);

        return () => document.removeEventListener('keydown', escape, true);
    }, []);

    return dialog;
}
