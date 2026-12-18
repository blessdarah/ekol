import { router } from '@inertiajs/react';
import { useRef, useState } from 'react';
import {
    start,
    template,
} from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { ErrorText, solidButtonClass } from '../../structure/ui';
import { t } from '../../../lib/i18n';

export interface CopySource {
    id: string;
    class: string | null;
    /** The year, for a scheme from last year; null for this term. */
    term: string | null;
    status: string;
    placed: number;
}

/**
 * How a teacher begins a scheme the school has opened: from the
 * syllabus as it stands, from another of their schemes, from a
 * template upload, or blank. Whatever they pick, they can change
 * everything afterwards.
 */
export function StartScheme({
    schemeId,
    level,
    syllabus,
    copyFrom,
}: {
    schemeId: string;
    level: string | null;
    syllabus: number;
    copyFrom: CopySource[];
}) {
    const [from, setFrom] = useState<
        'syllabus' | 'copy' | 'blank' | 'template'
    >(syllabus > 0 ? 'syllabus' : copyFrom.length > 0 ? 'copy' : 'blank');
    const [source, setSource] = useState<string | null>(
        copyFrom[0]?.id ?? null,
    );
    const [file, setFile] = useState<File | null>(null);
    const fileInput = useRef<HTMLInputElement>(null);
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [busy, setBusy] = useState(false);

    const options = [
        {
            key: 'syllabus' as const,
            title: level
                ? t('From the :level syllabus', { level })
                : t('From the syllabus'),
            recommended: syllabus > 0,
            disabled: syllabus === 0,
            text:
                syllabus > 0
                    ? t(
                          ':count sub-topics, already placed week by week in the syllabus order. Test and exam weeks stay free. You then adjust it to your class.',
                          { count: syllabus },
                      )
                    : t(
                          'The school has not written this term's syllabus for the subject yet.',
                      ),
        },
        {
            key: 'copy' as const,
            title: t('Copy another scheme'),
            recommended: false,
            disabled: copyFrom.length === 0,
            text:
                copyFrom.length > 0
                    ? t(
                          'Start from one of your schemes for the same subject and level, with its weeks.',
                      )
                    : t(
                          'You have no other scheme for this subject and level to copy yet.',
                      ),
        },
        {
            key: 'template' as const,
            title: t('From a template'),
            recommended: false,
            disabled: false,
            text: t(
                'Download a blank spreadsheet, fill in your topics and sub-topics offline, then upload it.',
            ),
        },
        {
            key: 'blank' as const,
            title: t('Blank'),
            recommended: false,
            disabled: false,
            text:
                syllabus > 0
                    ? t(
                          'Empty weeks. All :count syllabus sub-topics wait in "Not placed" for you to put in.',
                          { count: syllabus },
                      )
                    : t('Empty weeks. Add sub-topics of your own.'),
        },
    ];

    function begin() {
        setBusy(true);

        if (from === 'template') {
            const data = new FormData();
            data.append('from', 'template');
            if (file) {
                data.append('file', file);
            }

            router.post(start.url(schemeId), data, {
                forceFormData: true,
                onError: setErrors,
                onFinish: () => setBusy(false),
            });

            return;
        }

        router.post(
            start.url(schemeId),
            { from, copy_from: from === 'copy' ? source : null },
            {
                onError: setErrors,
                onFinish: () => setBusy(false),
            },
        );
    }

    return (
        <div className="flex max-w-[760px] flex-col gap-3">
            <h2 className="text-[14px] leading-5 font-semibold text-text">
                {t('How do you want to start?')}
            </h2>
            <div role="radiogroup" className="flex flex-col gap-3">
                {options.map((option) => {
                    const picked = from === option.key;

                    return (
                        <div
                            key={option.key}
                            className={`flex gap-3 rounded-lg border border-solid p-4 ${
                                picked
                                    ? 'border-primary bg-primary-tint'
                                    : 'border-border'
                            } ${option.disabled ? 'opacity-60' : ''}`}
                        >
                            <input
                                id={`start-${option.key}`}
                                type="radio"
                                name="start"
                                checked={picked}
                                disabled={option.disabled}
                                onChange={() => setFrom(option.key)}
                                className="mt-[3px] h-4 w-4 shrink-0 accent-primary"
                            />
                            <div className="flex min-w-0 flex-col gap-1">
                                <label
                                    htmlFor={`start-${option.key}`}
                                    className="cursor-pointer text-[15px] leading-5 font-semibold text-text"
                                >
                                    {option.title}
                                    {option.recommended && (
                                        <span className="font-normal text-primary">
                                            {' '}
                                            · {t('recommended')}
                                        </span>
                                    )}
                                </label>
                                <p className="text-[13px] leading-[19px] text-text-muted">
                                    {option.text}
                                </p>
                                {option.key === 'copy' &&
                                    copyFrom.length > 0 && (
                                        <div className="flex flex-wrap gap-2 pt-1">
                                            {copyFrom.map((candidate) => (
                                                <button
                                                    key={candidate.id}
                                                    type="button"
                                                    aria-pressed={
                                                        from === 'copy' &&
                                                        source === candidate.id
                                                    }
                                                    onClick={() => {
                                                        setFrom('copy');
                                                        setSource(candidate.id);
                                                    }}
                                                    className={`flex h-7 items-center rounded-full border border-solid px-3 text-[12px] ${
                                                        from === 'copy' &&
                                                        source === candidate.id
                                                            ? 'border-primary bg-white font-semibold text-primary'
                                                            : 'border-border bg-white text-text hover:bg-surface'
                                                    }`}
                                                >
                                                    {candidate.class} ·{' '}
                                                    {candidate.term ??
                                                        t('this term')}{' '}
                                                    ·{' '}
                                                    {t(':count placed', {
                                                        count: candidate.placed,
                                                    })}
                                                </button>
                                            ))}
                                        </div>
                                    )}
                                {option.key === 'template' && picked && (
                                    <div className="flex flex-col gap-2 pt-1">
                                        <a
                                            href={template.url()}
                                            className="text-[13px] font-semibold text-primary hover:underline"
                                        >
                                            {t('Download the template')} ↓
                                        </a>
                                        <input
                                            ref={fileInput}
                                            type="file"
                                            accept=".xlsx,.xls,.ods,.csv"
                                            onChange={(e) =>
                                                setFile(
                                                    e.target.files?.[0] ??
                                                        null,
                                                )
                                            }
                                            className="text-[13px] text-text file:mr-3 file:rounded-md file:border file:border-solid file:border-border file:bg-surface file:px-3 file:py-1 file:text-[13px] file:font-semibold file:text-text"
                                        />
                                    </div>
                                )}
                            </div>
                        </div>
                    );
                })}
            </div>
            <ErrorText
                message={
                    errors.from ??
                    errors.copy_from ??
                    errors.file ??
                    errors.scheme
                }
            />
            <div className="flex flex-wrap items-center gap-3 pt-1">
                <button
                    type="button"
                    disabled={
                        busy ||
                        (from === 'copy' && !source) ||
                        (from === 'template' && !file)
                    }
                    onClick={begin}
                    className={solidButtonClass}
                >
                    {t('Start planning')} <span aria-hidden>→</span>
                </button>
                <span className="text-[13px] text-text-muted">
                    {t('You can change everything afterwards.')}
                </span>
            </div>
        </div>
    );
}
