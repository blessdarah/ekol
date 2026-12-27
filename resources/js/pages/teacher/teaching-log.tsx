import { Head, Link, usePage } from '@inertiajs/react';
import { index as mySchemes } from '@/actions/App/Http/Controllers/TeacherSchemeController';
import { show } from '@/actions/App/Http/Controllers/TeachingLogController';
import { dayMonth } from '../../components/fees/ui';
import {
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { TableEmptyState } from '../../components/table/ui';
import {
    SchemeCard,
    closesIn,
    type SchemeSummary,
} from '../../components/teaching-log/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface LessonSummary {
    slot: string;
    date: string;
    period: string;
    time: string;
    class: string;
    subject: string;
    room: string | null;
    cover: boolean;
}

interface LessonCard extends LessonSummary {
    state: 'logged' | 'draft' | 'due' | 'later' | 'closed';
    now: boolean;
    logged_at: string | null;
    covered: string | null;
    attendance: boolean;
    closes_at: string;
}

interface Entry extends LessonSummary {
    covered: string | null;
    submitted: boolean;
    corrections: number;
}

interface TeachingLogProps {
    term: { label: string; week: number | null; weeks: number } | null;
    hasTimetable: boolean;
    coverage: { taught: number; total: number };
    today: LessonCard[];
    waiting: LessonCard[];
    due: LessonCard | null;
    entries: Entry[];
    counts: { logged: number; taught: number };
    scheme: SchemeSummary | null;
}

const monoCaps =
    'font-mono text-[11px] leading-[14px] tracking-[0.08em] uppercase';

const STATES: Record<
    LessonCard['state'],
    { label: string; dot: string; text: string }
> = {
    logged: { label: 'Logged', dot: 'bg-success', text: 'text-success' },
    draft: { label: 'Draft', dot: 'bg-warning', text: 'text-warning-text' },
    due: { label: 'Not written', dot: 'bg-warning', text: 'text-warning-text' },
    later: { label: 'Later today', dot: 'bg-border', text: 'text-text-muted' },
    closed: {
        label: 'Not logged · closed',
        dot: 'bg-danger',
        text: 'text-danger',
    },
};

function lessonHref(lesson: LessonSummary): string {
    return show.url({ slot: lesson.slot, date: lesson.date });
}

function TodayCard({ lesson }: { lesson: LessonCard }) {
    const state = STATES[lesson.state];
    const open = lesson.state !== 'later' && lesson.state !== 'closed';
    const due =
        lesson.now && (lesson.state === 'due' || lesson.state === 'draft');
    const body = (
        <>
            <span className="font-mono text-[11px] leading-[14px] text-text-muted">
                {lesson.period} · {lesson.time}
                {lesson.cover ? ` · ${t('cover')}` : ''}
                {due ? ` · ${t('due now')}` : ''}
            </span>
            <span className="truncate font-display text-[14px] leading-[18px] font-semibold text-text">
                {lesson.class} · {lesson.subject}
            </span>
            <span className="truncate text-[12px] leading-4 text-text-muted">
                {lesson.room ? t('Room :room', { room: lesson.room }) : ''}
                {lesson.room ? ' · ' : ''}
                {lesson.covered
                    ? lesson.covered
                    : lesson.state === 'later'
                      ? t('not taught yet')
                      : lesson.attendance
                        ? t('attendance saved')
                        : t('no register yet')}
            </span>
            <span
                className={`flex items-center gap-[6px] text-[12px] leading-4 font-medium ${state.text}`}
            >
                <span className={`h-[6px] w-[6px] rounded-full ${state.dot}`} />
                {lesson.state === 'logged' && lesson.logged_at
                    ? t('Logged :time', { time: lesson.logged_at })
                    : t(state.label)}
            </span>
        </>
    );
    const frame = `flex min-w-0 flex-col gap-[6px] rounded-lg border-solid p-3 ${
        due
            ? 'border-2 border-primary bg-surface'
            : 'border border-border bg-white'
    }`;

    return open ? (
        <Link href={lessonHref(lesson)} className={`${frame} hover:bg-surface`}>
            {body}
        </Link>
    ) : (
        <div className={frame}>{body}</div>
    );
}

function TeachingLog({
    term,
    hasTimetable,
    coverage,
    today,
    waiting,
    due,
    entries,
    counts,
    scheme,
}: TeachingLogProps) {
    const { school } = usePage<{ school: { sections: string[] } | null }>()
        .props;
    const formMasters = school?.sections.includes('secondary') ?? true;
    const logged = today.filter((lesson) => lesson.state === 'logged').length;

    return (
        <div className="flex flex-col gap-5">
            <Head title={t('Teaching log')} />
            <div className="flex flex-wrap items-end justify-between gap-4">
                <div className="flex min-w-0 flex-col gap-[6px]">
                    {term && (
                        <p className={`${monoCaps} text-text-muted`}>
                            {t(term.label)}
                            {term.week
                                ? ` · ${t('Week :week of :weeks', { week: term.week, weeks: term.weeks })}`
                                : ''}
                            {coverage.total > 0
                                ? ` · ${t(':taught of :total sub-topics covered', coverage)}`
                                : ''}
                        </p>
                    )}
                    <h1 className="font-display text-[28px] leading-8 font-extrabold tracking-[-0.02em] text-text sm:text-[40px] sm:leading-[44px]">
                        {t('Teaching log')}
                    </h1>
                    <p className="text-[13px] leading-[19px] text-text-muted sm:text-[14px]">
                        {t(
                            'One entry per lesson you teach: the record of what was actually covered, not what was planned.',
                        )}
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Link href={mySchemes.url()} className={outlineButtonClass}>
                        {t('Scheme of work')}
                    </Link>
                    {due && (
                        <Link
                            href={lessonHref(due)}
                            className={solidButtonClass}
                        >
                            {t('Log :period · :class', {
                                period: due.period,
                                class: due.class,
                            })}
                        </Link>
                    )}
                </div>
            </div>

            {!hasTimetable ? (
                <p className="rounded-md bg-surface p-4 text-[14px] text-text">
                    {t(
                        'There is no published timetable for this term yet. Lessons appear here to log once the office publishes it.',
                    )}
                </p>
            ) : (
                <section className="flex flex-col gap-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <span className={`${monoCaps} text-text-muted`}>
                            {t('Today · :count lessons · :logged logged', {
                                count: today.length,
                                logged,
                            })}
                        </span>
                        <span className="text-[12px] text-text-muted">
                            {t(
                                'A log can be written up to 48 hours after the lesson',
                            )}
                        </span>
                    </div>
                    {today.length === 0 ? (
                        <p className="rounded-md bg-surface p-4 text-[13px] text-text-muted">
                            {t('You have no lessons today.')}
                        </p>
                    ) : (
                        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                            {today.map((lesson) => (
                                <TodayCard
                                    key={`${lesson.slot}-${lesson.date}`}
                                    lesson={lesson}
                                />
                            ))}
                        </div>
                    )}
                </section>
            )}

            {waiting.length > 0 && (
                <section className="flex flex-col gap-2 rounded-lg border border-solid border-warning bg-warning-tint p-4">
                    <span className="text-[14px] font-semibold text-text">
                        {t('Still to log from earlier')}
                    </span>
                    <ul className="flex flex-col gap-2">
                        {waiting.map((lesson) => (
                            <li key={`${lesson.slot}-${lesson.date}`}>
                                <Link
                                    href={lessonHref(lesson)}
                                    className="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-md bg-white px-3 py-2 text-[13px] hover:underline"
                                >
                                    <span className="w-[90px] font-mono text-[12px] text-text-muted">
                                        {dayMonth(lesson.date, false)}
                                    </span>
                                    <span className="min-w-0 flex-1 font-medium text-text">
                                        {lesson.class} · {lesson.subject} ·{' '}
                                        {lesson.period}
                                    </span>
                                    <span className="text-[12px] text-warning-text">
                                        {lesson.state === 'draft'
                                            ? `${t('Draft')} · `
                                            : ''}
                                        {closesIn(lesson.closes_at)}
                                    </span>
                                    <span aria-hidden>→</span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            )}

            <div className="flex flex-col gap-6 xl:flex-row xl:items-start">
                <section className="flex min-w-0 flex-1 flex-col overflow-hidden rounded-xl border border-solid border-border">
                    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-solid border-border bg-surface px-4 py-3">
                        <span className="font-display text-[16px] font-bold text-text">
                            {t('Recent entries')}
                        </span>
                        {term && (
                            <span className="text-[13px] text-text-muted">
                                {t(':logged lessons logged of :taught taught', {
                                    logged: counts.logged,
                                    taught: counts.taught,
                                })}
                            </span>
                        )}
                    </div>
                    {entries.length === 0 ? (
                        <TableEmptyState title={t('No entries yet')}>
                            {t(
                                'Each lesson you log appears here, newest first.',
                            )}
                        </TableEmptyState>
                    ) : (
                        <ul className="flex flex-col">
                            {entries.map((entry) => (
                                <li
                                    key={`${entry.slot}-${entry.date}`}
                                    className="border-b border-solid border-border last:border-b-0"
                                >
                                    <Link
                                        href={lessonHref(entry)}
                                        className="flex flex-wrap items-center gap-x-4 gap-y-1 px-4 py-3 hover:bg-surface sm:flex-nowrap"
                                    >
                                        <span className="w-[90px] shrink-0 font-mono text-[12px] text-text-muted">
                                            {dayMonth(entry.date, false)}
                                        </span>
                                        <span className="flex w-[170px] shrink-0 flex-col">
                                            <span className="truncate text-[14px] font-semibold text-text">
                                                {entry.class} · {entry.period}
                                            </span>
                                            <span className="truncate text-[12px] text-text-muted">
                                                {entry.subject}
                                                {entry.room
                                                    ? ` · ${t('Room :room', { room: entry.room })}`
                                                    : ''}
                                            </span>
                                        </span>
                                        <span className="min-w-0 flex-1 truncate text-[13px] text-text">
                                            {entry.covered ?? '—'}
                                        </span>
                                        <span
                                            className={`shrink-0 rounded-full px-2 py-[2px] text-[12px] font-medium ${
                                                entry.submitted
                                                    ? 'bg-success-tint text-success'
                                                    : 'bg-warning-tint text-warning-text'
                                            }`}
                                        >
                                            {entry.submitted
                                                ? entry.corrections > 0
                                                    ? t('Logged · corrected')
                                                    : t('Logged')
                                                : t('Draft')}
                                        </span>
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    )}
                    <div className="flex flex-wrap justify-between gap-2 border-t border-solid border-border bg-surface px-4 py-3 text-[12px] text-text-muted">
                        <span>{t('The 30 most recent entries this term')}</span>
                        <span>
                            {t(
                                'A submitted log is locked; add a correction instead.',
                            )}
                        </span>
                    </div>
                </section>

                <aside className="flex shrink-0 flex-col gap-4 xl:w-[300px]">
                    {scheme && <SchemeCard scheme={scheme} />}
                    <div className="flex flex-col gap-2 rounded-lg bg-surface p-4">
                        <span className="text-[14px] font-semibold text-text">
                            {t('What a log is for')}
                        </span>
                        <ul className="flex list-disc flex-col gap-2 pl-4 text-[13px] leading-[18px] text-text">
                            <li>
                                {formMasters
                                    ? t(
                                          'Proof the lesson happened, for the form master and the office.',
                                      )
                                    : t(
                                          'Proof the lesson happened, for the class teacher and the office.',
                                      )}
                            </li>
                            <li>
                                {t(
                                    'Moving your scheme of work forward, sub-topic by sub-topic.',
                                )}
                            </li>
                            <li>
                                {t(
                                    'Showing the head of department where a class is falling behind.',
                                )}
                            </li>
                        </ul>
                    </div>
                    <div className="flex flex-col gap-1 rounded-lg border border-dashed border-border p-4">
                        <span className="text-[13px] font-semibold text-text">
                            {t('Attendance is separate')}
                        </span>
                        <p className="text-[12px] leading-[17px] text-text-muted">
                            {t(
                                'Marking the register does not write the log, and a lesson can be logged without a register.',
                            )}
                        </p>
                    </div>
                </aside>
            </div>
        </div>
    );
}

export default withAppShell(TeachingLog);
