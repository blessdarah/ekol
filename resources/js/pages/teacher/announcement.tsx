import { Head } from '@inertiajs/react';
import { index } from '@/actions/App/Http/Controllers/TeacherAnnouncementController';
import { type ReaderAnnouncement } from '../../components/announcements/model';
import { KindLabel } from '../../components/announcements/ui';
import PageHeader from '../../components/shell/page-header';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

function TeacherAnnouncement({
    announcement,
}: {
    announcement: ReaderAnnouncement;
}) {
    return (
        <article className="flex flex-col gap-6">
            <Head title={announcement.title} />
            <PageHeader
                root={{ label: t('Announcements'), href: index.url() }}
                trail={[{ label: announcement.title }]}
                title={announcement.title}
                meta={
                    <>
                        <KindLabel kind={announcement.kind} />
                        <span aria-hidden="true">·</span>
                        {announcement.published}
                        {announcement.author && ` · ${announcement.author}`}
                        {announcement.edited &&
                            ` · ${t('Text changed :when', { when: announcement.edited })}`}
                    </>
                }
            />
            <p className="max-w-[680px] border-t border-solid border-border pt-6 text-[16px] leading-[26px] break-words whitespace-pre-line text-text">
                {announcement.body}
            </p>
        </article>
    );
}

export default withAppShell(TeacherAnnouncement);
