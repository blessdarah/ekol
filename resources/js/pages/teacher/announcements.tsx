import { Head } from '@inertiajs/react';
import { index } from '@/actions/App/Http/Controllers/TeacherAnnouncementController';
import { type ReaderAnnouncement } from '../../components/announcements/model';
import { Pager } from '../../components/announcements/pager';
import { ReaderList } from '../../components/announcements/reader-list';
import PageHeader from '../../components/shell/page-header';
import { withAppShell } from '../../layouts/app-layout';
import { t } from '../../lib/i18n';

interface TeacherAnnouncementsProps {
    announcements: ReaderAnnouncement[];
    page: number;
    lastPage: number;
}

function TeacherAnnouncements({
    announcements,
    page,
    lastPage,
}: TeacherAnnouncementsProps) {
    return (
        <div className="flex flex-col gap-6">
            <Head title={t('Announcements')} />
            <PageHeader
                root={{ label: t('Announcements') }}
                title={t('Announcements')}
                sub={t('What the school tells its teachers, newest first.')}
            />
            {announcements.length === 0 ? (
                <p className="rounded-lg border border-solid border-border px-6 py-12 text-center text-[14px] leading-5 text-text-muted">
                    {t('The school has not published any announcement yet.')}
                </p>
            ) : (
                <div className="overflow-clip rounded-lg border border-solid border-border">
                    <ReaderList announcements={announcements} />
                </div>
            )}
            <Pager
                page={page}
                lastPage={lastPage}
                href={(target) => index.url({ query: { page: target } })}
            />
        </div>
    );
}

export default withAppShell(TeacherAnnouncements);
