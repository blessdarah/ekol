import { Link } from '@inertiajs/react';
import { index } from '@/actions/App/Http/Controllers/TeacherAnnouncementController';
import { t } from '../../../lib/i18n';
import { type ReaderAnnouncement } from '../../announcements/model';
import { ReaderList } from '../../announcements/reader-list';
import { Card } from './card';

/** The latest announcements she has not opened; nothing once she has. */
export function AnnouncementsCard({
    announcements,
}: {
    announcements: ReaderAnnouncement[];
}) {
    if (announcements.length === 0) {
        return null;
    }

    return (
        <Card title={t('New announcements')}>
            <ReaderList announcements={announcements} />
            <Link
                href={index.url()}
                className="border-t border-solid border-border px-4 py-3 text-[13px] leading-4 font-medium text-primary hover:underline"
            >
                {t('All announcements')}
            </Link>
        </Card>
    );
}
