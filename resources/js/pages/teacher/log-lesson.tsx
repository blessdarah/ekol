import { Head, Link, router } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import { show as attendanceShow } from '@/actions/App/Http/Controllers/AttendanceController';
import {
    correct,
    index,
    save,
} from '@/actions/App/Http/Controllers/TeachingLogController';
import { dayMonth } from '../../components/fees/ui';
import PageHeader from '../../components/shell/page-header';
import {
    ErrorText,
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import {
    SchemeCard,
    closesIn,
    type SchemeSummary,
} from '../../components/teaching-log/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

type Coverage = 'full' | 'partly';

interface Option {
    id: string;
    topic: string;
    label: string;
    week: number | null;
    periods: number;
    taught_on: string | null;
    /** Covered in part by an earlier lesson. */
    started: boolean;
}

interface LogLessonProps {
    lesson: {
        slot: string;
        date: string;
        date_label: string;
        period: string;
        time: string;
        class: string;
        subject: string;
        room: string | null;
        cover: boolean;
        teacher: string | null;
        class_teacher: boolean;
        today: boolean;
    };
    attendance: {
        present: number;
        absent: number;
        late: number;
        marked_at: string | null;
    } | null;
    log: {
        topic: string | null;
        notes: string | null;
        items: { id: string; coverage: Coverage }[];
        submitted_at: string | null;
        saved_at: string;
        corrections: { note: string; by: string | null; at: string }[];
    } | null;
    scheme: SchemeSummary | null;
    options: Option[];
    editable: boolean;
    closesAt: string | null;
}

const areaClass =
    'w-full rounded-md border border-solid border-border bg-surface px-3 py-2 text-[14px] leading-5 font-normal text-text outline-none focus:border-primary focus:bg-white';

const SHOWN = 6;

function Section({
    title,
    aside,
    children,
}: {
    title: string;
    aside?: string;
    children: React.ReactNode;
}) {
    return (
        <section className="flex flex-col gap-3 rounded-lg border border-solid border-border p-4">
            <div className="flex flex-wrap items-baseline justify-between gap-2">
                <h2 className="text-[15px] font-semibold text-text">{title}</h2>
                {aside && (
                    <span className="text-[12px] text-text-muted">{aside}</span>
                )}
            </div>
            {children}
        </section>
    );
}

function LogLesson({
    lesson,
    attendance,
    log,
    scheme,
    options,
    editable,
    closesAt,
}: LogLessonProps) {
    const [topic, setTopic] = useState(log?.topic ?? '');
    const [notes, setNotes] = useState(log?.notes ?? '');
    const [items, setItems] = useState<Record<string, Coverage>>(() =>
        Object.fromEntries(
            (log?.items ?? []).map((item) => [item.id, item.coverage]),
        ),
    );
    const [dirty, setDirty] = useState(false);
    const [saving, setSaving] = useState<'idle' | 'saving' | 'failed'>('idle');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [showAll, setShowAll] = useState(false);
    const [correction, setCorrection] = useState('');
    const [correctionErrors, setCorrectionErrors] = useState<
        Record<string, string>
    >({});
    const submitting = useRef(false);
    const submitted =
        log?.submitted_at !== null && log?.submitted_at !== undefined;
    const url = save.url({ slot: lesson.slot, date: lesson.date });

    const payload = (submit: boolean) => ({
        topic,
        notes,
        items: Object.entries(items).map(([id, coverage]) => ({
            id,
            coverage,
        })),
        submit,
    });

    function saveDraft() {
        setSaving('saving');
        router.put(url, payload(false), {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                setDirty(false);
                setSaving('idle');
            },
            onError: (failed) => {
                setErrors(failed);
                setSaving('failed');
            },
        });
    }

    // Drafts save on their own a moment after the teacher stops typing.
    useEffect(() => {
        if (!dirty || !editable || submitting.current) {
            return;
        }

        const timer = window.setTimeout(saveDraft, 1500);

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [dirty, topic, notes, items, editable]);

    function submit() {
        submitting.current = true;
        setSaving('saving');
        router.put(url, payload(true), {
            preserveScroll: true,
            onError: (failed) => {
                submitting.current = false;
                setErrors(failed);
                setSaving('idle');
            },
        });
    }

    function toggle(option: Option) {
        setDirty(true);
        setItems((current) => {
            const next = { ...current };

            if (next[option.id]) {
                delete next[option.id];
            } else {
                next[option.id] = 'full';
            }

            return next;
        });
    }

    function setCoverage(option: Option, coverage: Coverage) {
        setDirty(true);
        setItems((current) => ({ ...current, [option.id]: coverage }));
    }

    const ordered = [
        ...options.filter((option) => option.week !== null),
        ...options.filter((option) => option.week === null),
    ];
    const ticked = ordered.filter((option) => items[option.id]);
    const visible = showAll
        ? ordered
        : [
              ...ticked,
              ...ordered
                  .filter((option) => !items[option.id])
                  .slice(0, Math.max(0, SHOWN - ticked.length)),
          ].sort((a, b) => ordered.indexOf(a) - ordered.indexOf(b));
    const fully = ticked.filter((option) => items[option.id] === 'full').length;

    const status = submitted
        ? t('Submitted :date', {
              date: `${dayMonth(log.submitted_at!.slice(0, 10), false)} ${log.submitted_at!.slice(11)}`,
          })
        : saving === 'saving'
          ? t('Saving…')
          : saving === 'failed'
            ? t('Not saved')
            : dirty
              ? t('Unsaved changes')
              : log
                ? t('Draft saved :time', { time: log.saved_at })
                : t('Not started');

    return (
        <div className="flex flex-col gap-5">
            <Head title={t('Log this lesson')} />
            <PageHeader
                root={{ label: t('Teaching log'), href: index.url() }}
                trail={[
                    {
                        label: `${lesson.period} · ${lesson.class} · ${lesson.date_label}`,
                    },
                ]}
                title={submitted ? t('Lesson log') : t('Log this lesson')}
                sub={
                    submitted
                        ? t(
                              'Submitted logs are locked. If something is wrong, add a correction: it is kept with the date.',
                          )
                        : editable
                          ? t(
                                'Your draft saves as you type. Come back as often as you like until you submit.',
                            )
                          : t(
                                'This lesson can no longer be logged. A log can be written up to 48 hours after the lesson.',
                            )
                }
                action={
                    <span
                        className={`flex h-8 items-center gap-2 rounded-md border border-solid border-border px-3 text-[13px] ${saving === 'failed' ? 'text-danger' : 'text-text-muted'}`}
                    >
                        <span
                            className={`h-[6px] w-[6px] rounded-full ${submitted ? 'bg-success' : saving === 'failed' ? 'bg-danger' : 'bg-text-muted'}`}
                        />
                        {status}
                    </span>
                }
            />

            <div className="flex flex-col gap-6 xl:flex-row xl:items-start">
                <div className="flex min-w-0 flex-1 flex-col gap-4">
                    <section className="flex flex-col gap-1 rounded-lg bg-surface p-4">
                        <span className="font-mono text-[11px] tracking-[0.08em] text-text-muted uppercase">
                            {t('Lesson')}
                            {lesson.cover ? ` · ${t('you are covering')}` : ''}
                        </span>
                        <span className="font-display text-[20px] font-bold text-text">
                            {lesson.class} · {lesson.subject} · {lesson.period}
                        </span>
                        <span className="text-[13px] text-text-muted">
                            {lesson.date_label} · {lesson.time}
                            {lesson.room
                                ? ` · ${t('Room :room', { room: lesson.room })}`
                                : ''}
                            {lesson.teacher ? ` · ${lesson.teacher}` : ''} ·{' '}
                            {t('set by the office timetable')}
                        </span>
                    </section>

                    {attendance ? (
                        <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-solid border-success/40 bg-success-tint/50 px-4 py-3">
                            <span className="flex flex-col">
                                <span className="text-[14px] font-semibold text-text">
                                    {t('Attendance saved for this lesson')}
                                </span>
                                <span className="text-[12px] text-text-muted">
                                    {t(
                                        ':present present · :absent absent · :late late',
                                        attendance,
                                    )}
                                    {attendance.marked_at
                                        ? ` · ${t('saved :time', { time: attendance.marked_at })}`
                                        : ''}
                                </span>
                            </span>
                            {lesson.today && (
                                <Link
                                    href={attendanceShow.url({
                                        query: { lesson: lesson.slot },
                                    })}
                                    className="text-[13px] font-semibold text-primary hover:underline"
                                >
                                    {t('View')}
                                </Link>
                            )}
                        </section>
                    ) : (
                        <p className="rounded-lg border border-dashed border-border px-4 py-3 text-[13px] text-text-muted">
                            {t(
                                'No register was saved for this lesson. That is fine: attendance is separate from the log.',
                            )}
                        </p>
                    )}

                    <Section
                        title={t('Topics covered')}
                        aside={
                            scheme
                                ? t('from the scheme of work · :title', {
                                      title: scheme.title,
                                  })
                                : undefined
                        }
                    >
                        {!scheme ? (
                            <p className="text-[13px] text-text-muted">
                                {t(
                                    'There is no scheme of work for this class and subject this term, so just say below what you covered.',
                                )}
                            </p>
                        ) : options.length === 0 ? (
                            <p className="text-[13px] text-text-muted">
                                {t(
                                    'Every sub-topic of the scheme is already taught. Say below what you covered.',
                                )}
                            </p>
                        ) : (
                            <ul className="flex flex-col gap-2">
                                {visible.map((option) => {
                                    const coverage = items[option.id];

                                    return (
                                        <li
                                            key={option.id}
                                            className={`flex flex-wrap items-center gap-3 rounded-md border border-solid px-3 py-2 ${
                                                coverage
                                                    ? 'border-primary bg-primary-tint/40'
                                                    : 'border-border'
                                            }`}
                                        >
                                            <label className="flex min-w-0 flex-1 cursor-pointer items-center gap-3">
                                                <input
                                                    type="checkbox"
                                                    checked={Boolean(coverage)}
                                                    disabled={!editable}
                                                    onChange={() =>
                                                        toggle(option)
                                                    }
                                                    className="h-4 w-4 shrink-0 accent-primary"
                                                />
                                                <span className="min-w-0 flex-1 text-[14px] text-text">
                                                    {option.label}
                                                    <span className="text-[12px] text-text-muted">
                                                        {' '}
                                                        · {option.topic}
                                                    </span>
                                                </span>
                                            </label>
                                            {coverage ? (
                                                <span
                                                    role="radiogroup"
                                                    aria-label={t(
                                                        'How much of :label',
                                                        { label: option.label },
                                                    )}
                                                    className="flex overflow-hidden rounded-md border border-solid border-border text-[12px]"
                                                >
                                                    {(
                                                        [
                                                            [
                                                                'full',
                                                                t('Fully'),
                                                            ],
                                                            [
                                                                'partly',
                                                                t('Partly'),
                                                            ],
                                                        ] as const
                                                    ).map(([key, label]) => (
                                                        <button
                                                            key={key}
                                                            type="button"
                                                            role="radio"
                                                            aria-checked={
                                                                coverage === key
                                                            }
                                                            disabled={!editable}
                                                            onClick={() =>
                                                                setCoverage(
                                                                    option,
                                                                    key,
                                                                )
                                                            }
                                                            className={`px-2 py-1 ${
                                                                coverage === key
                                                                    ? key ===
                                                                      'full'
                                                                        ? 'bg-primary text-white'
                                                                        : 'bg-warning text-white'
                                                                    : 'bg-white text-text-muted hover:bg-surface'
                                                            }`}
                                                        >
                                                            {label}
                                                        </button>
                                                    ))}
                                                </span>
                                            ) : (
                                                <span className="text-[12px] text-text-muted">
                                                    {option.started
                                                        ? t('started earlier')
                                                        : option.week
                                                          ? t(
                                                                'planned W:week',
                                                                {
                                                                    week: option.week,
                                                                },
                                                            )
                                                          : t('not placed')}
                                                </span>
                                            )}
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                        {options.length > SHOWN && (
                            <button
                                type="button"
                                onClick={() => setShowAll(!showAll)}
                                className="self-start text-[13px] font-medium text-primary hover:underline"
                            >
                                {showAll
                                    ? t('Show fewer')
                                    : t('Show all :count sub-topics left', {
                                          count: options.length,
                                      })}
                            </button>
                        )}
                        <ErrorText message={errors.items} />
                    </Section>

                    <Section
                        title={t('What you actually covered')}
                        aside={
                            lesson.class_teacher
                                ? t('Shown to the class teacher')
                                : t('Shown to the form master')
                        }
                    >
                        <textarea
                            value={topic}
                            rows={3}
                            maxLength={2000}
                            readOnly={!editable}
                            onChange={(event) => {
                                setDirty(true);
                                setTopic(event.target.value);
                            }}
                            placeholder={t(
                                'e.g. 6.4 finished with two worked examples; 6.5 started, then we went back over the chain rule.',
                            )}
                            className={areaClass}
                        />
                        <ErrorText message={errors.topic} />
                    </Section>

                    <Section
                        title={t('Notes & homework')}
                        aside={t('optional')}
                    >
                        <textarea
                            value={notes}
                            rows={2}
                            maxLength={2000}
                            readOnly={!editable}
                            onChange={(event) => {
                                setDirty(true);
                                setNotes(event.target.value);
                            }}
                            placeholder={t(
                                'Homework set, anything to follow up next lesson',
                            )}
                            className={areaClass}
                        />
                    </Section>

                    <ErrorText message={errors.log} />

                    {editable && (
                        <div className="flex flex-wrap items-center gap-3">
                            <button
                                type="button"
                                onClick={saveDraft}
                                className={outlineButtonClass}
                            >
                                {t('Save draft')}
                            </button>
                            <button
                                type="button"
                                disabled={saving === 'saving'}
                                onClick={submit}
                                className={solidButtonClass}
                            >
                                {t('Submit lesson')}
                            </button>
                            <span className="max-w-[420px] text-[12px] leading-[17px] text-text-muted">
                                {t(
                                    'Submitting locks the log. You can still add a correction afterwards.',
                                )}
                                {closesAt
                                    ? ` ${t('This lesson :closes.', { closes: closesIn(closesAt) })}`
                                    : ''}
                            </span>
                        </div>
                    )}

                    {submitted && (
                        <Section title={t('Corrections')}>
                            {log.corrections.length === 0 && (
                                <p className="text-[13px] text-text-muted">
                                    {t('No corrections.')}
                                </p>
                            )}
                            {log.corrections.map((item, position) => (
                                <div
                                    key={position}
                                    className="flex flex-col gap-1 border-l-2 border-solid border-warning pl-3"
                                >
                                    <span className="text-[12px] text-text-muted">
                                        {dayMonth(item.at.slice(0, 10), false)}{' '}
                                        {item.at.slice(11)}
                                        {item.by ? ` · ${item.by}` : ''}
                                    </span>
                                    <span className="text-[14px] text-text">
                                        {item.note}
                                    </span>
                                </div>
                            ))}
                            <div className="flex flex-col gap-2 border-t border-solid border-border pt-3">
                                <textarea
                                    value={correction}
                                    rows={2}
                                    maxLength={1000}
                                    onChange={(event) =>
                                        setCorrection(event.target.value)
                                    }
                                    placeholder={t(
                                        'What was wrong, and what is right',
                                    )}
                                    className={areaClass}
                                />
                                <ErrorText message={correctionErrors.note} />
                                <button
                                    type="button"
                                    disabled={correction.trim() === ''}
                                    onClick={() =>
                                        router.post(
                                            correct.url({
                                                slot: lesson.slot,
                                                date: lesson.date,
                                            }),
                                            { note: correction },
                                            {
                                                preserveScroll: true,
                                                onSuccess: () => {
                                                    setCorrection('');
                                                    setCorrectionErrors({});
                                                },
                                                onError: setCorrectionErrors,
                                            },
                                        )
                                    }
                                    className={`${outlineButtonClass} self-start`}
                                >
                                    {t('Add a correction')}
                                </button>
                            </div>
                        </Section>
                    )}
                </div>

                <aside className="flex shrink-0 flex-col gap-4 xl:w-[300px]">
                    {scheme && (
                        <>
                            <SchemeCard scheme={scheme} />
                            {editable && fully > 0 && (
                                <p className="-mt-2 px-1 text-[12px] leading-[17px] text-text-muted">
                                    {t(
                                        'Submitting ticks :count more in the scheme: :after of :total.',
                                        {
                                            count: fully,
                                            after: scheme.taught + fully,
                                            total: scheme.total,
                                        },
                                    )}
                                </p>
                            )}
                        </>
                    )}
                    <div className="flex flex-col gap-2 rounded-lg bg-surface p-4">
                        <span className="text-[14px] font-semibold text-text">
                            {t('When you submit')}
                        </span>
                        <ul className="flex list-disc flex-col gap-2 pl-4 text-[13px] leading-[18px] text-text">
                            <li>
                                {t(
                                    'The entry appears in your teaching log, dated to this lesson.',
                                )}
                            </li>
                            <li>
                                {t(
                                    'Sub-topics you covered fully are ticked in the scheme of work. Those covered partly stay to teach.',
                                )}
                            </li>
                            <li>
                                {t(
                                    'The log is locked. Corrections are added as dated notes.',
                                )}
                            </li>
                        </ul>
                    </div>
                    {lesson.cover && (
                        <div className="flex flex-col gap-1 rounded-lg border border-dashed border-border p-4">
                            <span className="text-[13px] font-semibold text-text">
                                {t('Covering for someone')}
                            </span>
                            <p className="text-[12px] leading-[17px] text-text-muted">
                                {t(
                                    'Log against the timetable’s subject. It counts in the class’s scheme of work.',
                                )}
                            </p>
                        </div>
                    )}
                </aside>
            </div>
        </div>
    );
}

export default withAppShell(LogLesson);
