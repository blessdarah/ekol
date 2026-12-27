import { Head, Link, router } from '@inertiajs/react';
import { useState } from 'react';
import {
    destroy,
    edit,
    index,
    publish,
    unschedule,
} from '@/actions/App/Http/Controllers/AnnouncementController';
import { ConfirmDialog } from '../../components/announcements/confirm-dialog';
import {
    type AnnouncementKind,
    type AnnouncementStatus,
} from '../../components/announcements/model';
import {
    KindLabel,
    StatusPill,
    chipClass,
} from '../../components/announcements/ui';
import PageHeader from '../../components/shell/page-header';
import {
    capsLabelClass,
    outlineButtonClass,
    solidButtonClass,
} from '../../components/structure/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface TeacherRow {
    id: string;
    name: string;
    opened: string | null;
    has_account: boolean;
}

interface ShowProps {
    announcement: {
        id: string;
        kind: AnnouncementKind;
        status: AnnouncementStatus;
        title: string;
        body: string | null;
        title_fr: string | null;
        body_fr: string | null;
        when: string | null;
        edited: string | null;
        author: string | null;
    };
    teachers: TeacherRow[];
    history: {
        id: string;
        action: string;
        by: string | null;
        on: string | null;
    }[];
}

const ACTIONS: Record<string, string> = {
    drafted: 'Saved as a draft',
    scheduled: 'Scheduled',
    unscheduled: 'Moved back to drafts',
    published: 'Published',
    edited: 'Text changed',
};

type Question = 'publish' | 'delete';

function AnnouncementPage({ announcement, teachers, history }: ShowProps) {
    const [question, setQuestion] = useState<Question | null>(null);
    const [busy, setBusy] = useState(false);
    const [listed, setListed] = useState<'waiting' | 'opened'>('waiting');
    const scheduled = announcement.status === 'scheduled';
    const opened = teachers.filter((teacher) => teacher.opened !== null);
    const waiting = teachers.filter((teacher) => teacher.opened === null);
    const rows = listed === 'opened' ? opened : waiting;
    const visit = {
        onStart: () => setBusy(true),
        onFinish: () => {
            setBusy(false);
            setQuestion(null);
        },
    };
    const texts = [
        { language: 'en', title: announcement.title, body: announcement.body },
        ...(announcement.title_fr && announcement.body_fr
            ? [
                  {
                      language: 'fr',
                      title: announcement.title_fr,
                      body: announcement.body_fr,
                  },
              ]
            : []),
    ];

    return (
        <div className="flex flex-col gap-6">
            <Head title={announcement.title} />
            <PageHeader
                root={{ label: t('Announcements'), href: index.url() }}
                trail={[{ label: announcement.title }]}
                title={announcement.title}
                badge={<StatusPill status={announcement.status} />}
                meta={
                    <>
                        {scheduled
                            ? t('Teachers see it on :when', {
                                  when: announcement.when,
                              })
                            : announcement.when}
                        {announcement.author && ` · ${announcement.author}`}
                        {announcement.edited &&
                            ` · ${t('Text changed :when', { when: announcement.edited })}`}
                    </>
                }
                action={
                    <>
                        <button
                            type="button"
                            onClick={() => setQuestion('delete')}
                            className={`${outlineButtonClass} text-danger!`}
                        >
                            {t('Delete')}
                        </button>
                        {scheduled && (
                            <button
                                type="button"
                                disabled={busy}
                                onClick={() =>
                                    router.post(
                                        unschedule.url(announcement.id),
                                        {},
                                        visit,
                                    )
                                }
                                className={outlineButtonClass}
                            >
                                {t('Move to drafts')}
                            </button>
                        )}
                        <Link
                            href={edit.url(announcement.id)}
                            className={outlineButtonClass}
                        >
                            {t('Edit')}
                        </Link>
                        {scheduled && (
                            <button
                                type="button"
                                onClick={() => setQuestion('publish')}
                                className={solidButtonClass}
                            >
                                {t('Publish now')}
                            </button>
                        )}
                    </>
                }
            />

            <div className="flex flex-col gap-8 border-t border-solid border-border pt-6 lg:flex-row">
                <div className="flex min-w-0 flex-1 flex-col gap-6">
                    {texts.map((text) => (
                        <article
                            key={text.language}
                            className="flex flex-col gap-2 rounded-lg border border-solid border-border p-5"
                        >
                            <span className="text-[12px] leading-4 text-text-muted">
                                <KindLabel kind={announcement.kind} />
                                {texts.length > 1 &&
                                    ` · ${text.language === 'fr' ? 'Français' : 'English'}`}
                            </span>
                            <h2
                                lang={text.language}
                                className="font-display text-[20px] leading-7 font-bold break-words text-text"
                            >
                                {text.title}
                            </h2>
                            <p
                                lang={text.language}
                                className="text-[15px] leading-6 break-words whitespace-pre-line text-text"
                            >
                                {text.body}
                            </p>
                        </article>
                    ))}

                    {!scheduled && (
                        <section className="flex flex-col gap-3">
                            <h2 className={capsLabelClass}>
                                {t('Who opened it')}
                            </h2>
                            <div className="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    aria-pressed={listed === 'waiting'}
                                    onClick={() => setListed('waiting')}
                                    className={chipClass(listed === 'waiting')}
                                >
                                    {t('Not opened yet')} · {waiting.length}
                                </button>
                                <button
                                    type="button"
                                    aria-pressed={listed === 'opened'}
                                    onClick={() => setListed('opened')}
                                    className={chipClass(listed === 'opened')}
                                >
                                    {t('Opened')} · {opened.length}
                                </button>
                            </div>
                            {rows.length === 0 ? (
                                <p className="rounded-md bg-surface px-4 py-3 text-[13px] leading-[19px] text-text-muted">
                                    {teachers.length === 0
                                        ? t('No teacher is registered yet.')
                                        : listed === 'opened'
                                          ? t('No teacher has opened it yet.')
                                          : t('Every teacher has opened it.')}
                                </p>
                            ) : (
                                <ul className="overflow-clip rounded-lg border border-solid border-border">
                                    {rows.map((teacher) => (
                                        <li
                                            key={teacher.id}
                                            className="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 border-b border-solid border-border px-4 py-3 text-[14px] leading-5 last:border-b-0"
                                        >
                                            <span className="text-text">
                                                {teacher.name}
                                            </span>
                                            <span className="text-[13px] text-text-muted">
                                                {teacher.opened ??
                                                    (teacher.has_account
                                                        ? ''
                                                        : t(
                                                              'Has not set up an account yet',
                                                          ))}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    )}
                </div>

                <aside className="flex flex-col gap-6 border-solid border-border lg:w-[280px] lg:shrink-0 lg:border-l lg:pl-6">
                    {!scheduled && (
                        <div className="flex flex-col gap-1">
                            <h2 className={capsLabelClass}>{t('Opened by')}</h2>
                            <p className="font-display text-[28px] leading-9 font-bold text-text">
                                {t(':count of :all', {
                                    count: opened.length,
                                    all: teachers.length,
                                })}
                            </p>
                        </div>
                    )}
                    <div className="flex flex-col gap-2">
                        <h2 className={capsLabelClass}>{t('History')}</h2>
                        <ul className="flex flex-col gap-3">
                            {history.map((event) => (
                                <li
                                    key={event.id}
                                    className="flex flex-col text-[13px] leading-[18px]"
                                >
                                    <span className="text-text">
                                        {t(
                                            ACTIONS[event.action] ??
                                                event.action,
                                        )}
                                    </span>
                                    <span className="text-text-muted">
                                        {event.on}
                                        {event.by && ` · ${event.by}`}
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </div>
                </aside>
            </div>

            {question === 'publish' && (
                <ConfirmDialog
                    title={t('Publish this announcement?')}
                    confirmLabel={t('Publish now')}
                    busy={busy}
                    onClose={() => setQuestion(null)}
                    onConfirm={() =>
                        router.post(publish.url(announcement.id), {}, visit)
                    }
                >
                    {t(
                        'Teachers see it straight away. You can still correct the text or delete it afterwards.',
                    )}
                </ConfirmDialog>
            )}
            {question === 'delete' && (
                <ConfirmDialog
                    title={t('Delete this announcement?')}
                    confirmLabel={t('Delete')}
                    danger
                    busy={busy}
                    onClose={() => setQuestion(null)}
                    onConfirm={() =>
                        router.delete(destroy.url(announcement.id), visit)
                    }
                >
                    {scheduled
                        ? t(
                              'Teachers will never see it. This cannot be undone.',
                          )
                        : t(
                              'Teachers will no longer see it, and the list of who opened it goes too. This cannot be undone.',
                          )}
                </ConfirmDialog>
            )}
        </div>
    );
}

export default withAppShell(AnnouncementPage);
