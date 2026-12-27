import { Head, Link } from '@inertiajs/react';
import {
    create,
    edit,
    index,
    show,
} from '@/actions/App/Http/Controllers/AnnouncementController';
import {
    type AnnouncementKind,
    type AnnouncementStatus,
} from '../../components/announcements/model';
import { Pager } from '../../components/announcements/pager';
import {
    KindLabel,
    StatusPill,
    chipClass,
} from '../../components/announcements/ui';
import PageHeader from '../../components/shell/page-header';
import {
    PlusIcon,
    capsLabelClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t, tChoice } from '../../lib/i18n';

interface Row {
    id: string;
    kind: AnnouncementKind;
    title: string;
    french: boolean;
    status: AnnouncementStatus;
    when: string | null;
    opened: number;
}

interface AnnouncementsProps {
    status: AnnouncementStatus | null;
    teachers: number;
    counts: Record<AnnouncementStatus, number>;
    term: { published: number; opened_percent: number | null } | null;
    announcements: { data: Row[]; page: number; lastPage: number };
}

const FILTERS: { status: AnnouncementStatus; label: string }[] = [
    { status: 'published', label: 'Published' },
    { status: 'scheduled', label: 'Scheduled' },
    { status: 'draft', label: 'Drafts' },
];

const columns =
    'sm:grid sm:grid-cols-[minmax(0,1fr)_170px_110px_120px] sm:items-center sm:gap-4';

function Announcements({
    status,
    teachers,
    counts,
    term,
    announcements,
}: AnnouncementsProps) {
    const everything = counts.published + counts.scheduled + counts.draft;
    const stats = [
        {
            label: term ? t('Published this term') : t('Published'),
            value: term?.published ?? counts.published,
        },
        { label: t('Scheduled'), value: counts.scheduled },
        {
            label: t('Opened, on average'),
            value:
                term?.opened_percent === null || !term
                    ? '—'
                    : `${term.opened_percent}%`,
        },
    ];

    return (
        <div className="flex flex-col gap-6">
            <Head title={t('Announcements')} />
            <PageHeader
                root={{ label: t('Announcements') }}
                title={t('Announcements')}
                sub={tChoice(
                    '{0} Messages from the school to its teachers. No teacher is registered yet.|{1} Messages from the school to its :count teacher.|[2,*] Messages from the school to its :count teachers.',
                    teachers,
                )}
                action={
                    <Link href={create.url()} className={solidButtonClass}>
                        <PlusIcon />
                        {t('New announcement')}
                    </Link>
                }
            />

            <div className="grid grid-cols-3 border-y border-solid border-border">
                {stats.map((stat, position) => (
                    <div
                        key={stat.label}
                        className={`flex flex-col justify-between gap-[2px] py-3 ${position === 0 ? 'pr-3' : 'border-l border-solid border-border px-3 sm:px-4'}`}
                    >
                        <span className={capsLabelClass}>{stat.label}</span>
                        <span className="font-display text-[24px] leading-8 font-bold text-text">
                            {stat.value}
                        </span>
                    </div>
                ))}
            </div>

            <nav
                aria-label={t('Filter by status')}
                className="flex flex-wrap gap-2"
            >
                <Link
                    href={index.url()}
                    aria-current={status === null ? 'page' : undefined}
                    className={chipClass(status === null)}
                >
                    {t('All')} · {everything}
                </Link>
                {FILTERS.map((filter) => (
                    <Link
                        key={filter.status}
                        href={index.url({ query: { status: filter.status } })}
                        aria-current={
                            status === filter.status ? 'page' : undefined
                        }
                        className={chipClass(status === filter.status)}
                    >
                        {t(filter.label)} · {counts[filter.status]}
                    </Link>
                ))}
            </nav>

            {announcements.data.length === 0 ? (
                <div className="flex flex-col items-center gap-2 rounded-lg border border-solid border-border px-6 py-12 text-center">
                    <p className="text-[15px] leading-5 font-semibold text-text">
                        {everything === 0
                            ? t('No announcements yet')
                            : t('Nothing here')}
                    </p>
                    <p className="max-w-[420px] text-[13px] leading-[19px] text-text-muted">
                        {everything === 0
                            ? t(
                                  'Write the first one. Teachers find it in their menu and on their Today page.',
                              )
                            : t('No announcement has this status.')}
                    </p>
                </div>
            ) : (
                <div className="overflow-clip rounded-lg border border-solid border-border">
                    <div
                        className={`hidden border-b border-solid border-border bg-surface px-4 py-2 ${columns} ${capsLabelClass}`}
                    >
                        <span>{t('Announcement')}</span>
                        <span>{t('When')}</span>
                        <span>{t('Status')}</span>
                        <span>{t('Opened by')}</span>
                    </div>
                    <ul>
                        {announcements.data.map((row) => (
                            <li
                                key={row.id}
                                className="border-b border-solid border-border last:border-b-0"
                            >
                                <Link
                                    href={
                                        row.status === 'draft'
                                            ? edit.url(row.id)
                                            : show.url(row.id)
                                    }
                                    className={`flex flex-col gap-2 px-4 py-3 hover:bg-surface ${columns}`}
                                >
                                    <span className="flex min-w-0 flex-col gap-[2px]">
                                        <span className="text-[14px] leading-5 font-semibold break-words text-text">
                                            {row.title}
                                        </span>
                                        <span className="text-[12px] leading-4 text-text-muted">
                                            <KindLabel kind={row.kind} /> ·{' '}
                                            {row.french
                                                ? t('English and French')
                                                : t('English only')}
                                        </span>
                                    </span>
                                    <span className="text-[13px] leading-[18px] text-text-muted sm:text-text">
                                        {row.status === 'draft'
                                            ? t('Last saved :when', {
                                                  when: row.when,
                                              })
                                            : row.when}
                                    </span>
                                    <span className="flex items-center gap-3">
                                        <StatusPill status={row.status} />
                                        {row.status === 'published' && (
                                            <span className="text-[13px] text-text-muted sm:hidden">
                                                {t('Opened by :count of :all', {
                                                    count: row.opened,
                                                    all: teachers,
                                                })}
                                            </span>
                                        )}
                                    </span>
                                    <span className="hidden text-[13px] text-text sm:block">
                                        {row.status === 'published'
                                            ? t(':count of :all', {
                                                  count: row.opened,
                                                  all: teachers,
                                              })
                                            : '—'}
                                    </span>
                                </Link>
                            </li>
                        ))}
                    </ul>
                </div>
            )}

            <Pager
                page={announcements.page}
                lastPage={announcements.lastPage}
                href={(page) =>
                    index.url({
                        query: { page, ...(status ? { status } : {}) },
                    })
                }
            />
        </div>
    );
}

export default withAppShell(Announcements);
