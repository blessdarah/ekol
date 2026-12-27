import { Link } from '@inertiajs/react';
import { show } from '@/actions/App/Http/Controllers/TeacherAnnouncementController';
import { t } from '../../lib/i18n';
import { type ReaderAnnouncement } from './model';
import { KindLabel } from './ui';

/** Announcements for a teacher to open; the unread ones are marked. */
export function ReaderList({
    announcements,
}: {
    announcements: ReaderAnnouncement[];
}) {
    return (
        <ul>
            {announcements.map((announcement) => (
                <li
                    key={announcement.id}
                    className="border-b border-solid border-border last:border-b-0"
                >
                    <Link
                        href={show.url(announcement.id)}
                        className="flex gap-3 px-4 py-4 hover:bg-surface"
                    >
                        <span className="flex h-5 w-2 shrink-0 items-center">
                            {announcement.unread && (
                                <span
                                    role="img"
                                    aria-label={t('Not opened yet')}
                                    className="size-2 rounded-full bg-primary"
                                />
                            )}
                        </span>
                        <span className="flex min-w-0 flex-1 flex-col gap-1">
                            <span
                                className={`text-[15px] leading-5 break-words text-text ${announcement.unread ? 'font-semibold' : 'font-medium'}`}
                            >
                                {announcement.title}
                            </span>
                            <span className="line-clamp-2 text-[13px] leading-[19px] break-words text-text-muted">
                                {announcement.body}
                            </span>
                            <span className="text-[12px] leading-4 text-text-muted">
                                <KindLabel kind={announcement.kind} /> ·{' '}
                                {announcement.published}
                            </span>
                        </span>
                    </Link>
                </li>
            ))}
        </ul>
    );
}
