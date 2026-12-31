import { router } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { submit } from '@/actions/App/Http/Controllers/TeacherSchemeController';
import {
    ErrorText,
    fieldLabelClass,
    outlineButtonClass,
    solidButtonClass,
} from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { type Check } from './side';

/**
 * Hand the scheme in: the same checks as on the page, a note for the
 * approver if something needs explaining, and who decides.
 */
export function SubmitDialog({
    schemeId,
    title,
    checks,
    approval,
    again,
    onClose,
}: {
    schemeId: string;
    title: string;
    checks: Check[];
    approval: string;
    again: boolean;
    onClose: () => void;
}) {
    const [note, setNote] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);
    const needsApproval = approval !== 'none';
    const warnings = checks.filter((check) => !check.ok).length;

    useEffect(() => {
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                onClose();
            }
        };
        document.addEventListener('keydown', escape);

        return () => document.removeEventListener('keydown', escape);
    }, [onClose]);

    function send() {
        setBusy(true);
        router.post(
            submit.url(schemeId),
            { note },
            {
                preserveScroll: true,
                onSuccess: onClose,
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    }

    return (
        <div
            role="dialog"
            aria-modal="true"
            aria-label={t('Submit :title', { title })}
            className="fixed inset-0 z-50 flex items-center justify-center bg-text/40 p-4"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    onClose();
                }
            }}
        >
            <div className="flex w-full max-w-[520px] flex-col gap-4 rounded-lg bg-white p-6">
                <div className="flex flex-col gap-2">
                    <h2 className="font-display text-[22px] leading-7 font-bold tracking-[-0.01em] text-text">
                        {needsApproval
                            ? again
                                ? t('Submit :title again?', { title })
                                : t('Submit :title for approval?', { title })
                            : t('Submit :title?', { title })}
                    </h2>
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {needsApproval
                            ? approval === 'principal'
                                ? t(
                                      'The principal approves it or asks for changes. You can take it back to edit until then.',
                                  )
                                : t(
                                      'Your head of department approves it or asks for changes. You can take it back to edit until then.',
                                  )
                            : t(
                                  'No approval is needed this term: it is approved as soon as you submit it.',
                              )}
                    </p>
                </div>
                <ul className="flex flex-col border-y border-solid border-border">
                    {checks.map((check) => (
                        <li
                            key={check.text}
                            className="flex items-start gap-[10px] border-b border-solid border-border py-[10px] text-[14px] leading-5 text-text last:border-b-0"
                        >
                            <span
                                className={`mt-[7px] h-[7px] w-[7px] shrink-0 rounded-full ${check.ok ? 'bg-success' : 'bg-warning'}`}
                            />
                            {check.text}
                        </li>
                    ))}
                </ul>
                {warnings > 0 && (
                    <p className="text-[13px] text-text-muted">
                        {t(
                            'You can submit with warnings. The approver sees them too; a note helps.',
                        )}
                    </p>
                )}
                {needsApproval && (
                    <label className="flex flex-col gap-[6px]">
                        <span className={fieldLabelClass}>
                            {t('Note for the approver')}{' '}
                            <span className="font-normal text-text-muted">
                                · {t('optional')}
                            </span>
                        </span>
                        <textarea
                            value={note}
                            rows={3}
                            maxLength={1000}
                            onChange={(event) => setNote(event.target.value)}
                            placeholder={
                                again
                                    ? t('What did you change?')
                                    : t('Anything to explain about the plan')
                            }
                            className="w-full rounded-md border border-solid border-border bg-white px-3 py-2 text-[14px] leading-5 font-normal text-text outline-none focus:border-primary"
                        />
                        <ErrorText message={errors.note} />
                    </label>
                )}
                <ErrorText message={errors.scheme} />
                <div className="flex justify-end gap-2">
                    <button
                        type="button"
                        onClick={onClose}
                        className={outlineButtonClass}
                    >
                        {t('Keep editing')}
                    </button>
                    <button
                        type="button"
                        disabled={busy}
                        onClick={send}
                        className={solidButtonClass}
                    >
                        {needsApproval
                            ? again
                                ? t('Submit again')
                                : t('Submit for approval')
                            : t('Submit')}
                    </button>
                </div>
            </div>
        </div>
    );
}
