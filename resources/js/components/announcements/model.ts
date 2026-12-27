export type AnnouncementKind =
    | 'general'
    | 'meeting'
    | 'event'
    | 'exam'
    | 'fees'
    | 'urgent';

export type AnnouncementStatus = 'draft' | 'scheduled' | 'published';

/** What the kinds are called; written in English, translated where shown. */
export const KIND_LABELS: Record<AnnouncementKind, string> = {
    general: 'General',
    meeting: 'Meeting',
    event: 'Event',
    exam: 'Exam',
    fees: 'Fees',
    urgent: 'Urgent',
};

export const KINDS = Object.keys(KIND_LABELS) as AnnouncementKind[];

/** An announcement as a teacher reads it, in the teacher's language. */
export interface ReaderAnnouncement {
    id: string;
    kind: AnnouncementKind;
    title: string;
    body: string;
    published: string | null;
    edited: string | null;
    author: string | null;
    unread: boolean;
}
