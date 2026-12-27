import { t } from '../../lib/i18n';
import {
    KIND_LABELS,
    type AnnouncementKind,
    type AnnouncementStatus,
} from './model';

const STATUSES: Record<AnnouncementStatus, { label: string; pill: string }> = {
    draft: {
        label: 'Draft',
        pill: 'border border-solid border-border bg-surface text-text-muted',
    },
    scheduled: { label: 'Scheduled', pill: 'bg-science-tint text-science' },
    published: { label: 'Published', pill: 'bg-success-tint text-success' },
};

export function StatusPill({ status }: { status: AnnouncementStatus }) {
    return (
        <span
            className={`inline-flex h-6 shrink-0 items-center rounded-full px-[10px] text-[12px] leading-4 font-medium whitespace-nowrap ${STATUSES[status].pill}`}
        >
            {t(STATUSES[status].label)}
        </span>
    );
}

/** What the announcement is about; an urgent one stands out. */
export function KindLabel({ kind }: { kind: AnnouncementKind }) {
    return (
        <span
            className={
                kind === 'urgent' ? 'font-semibold text-danger' : undefined
            }
        >
            {t(KIND_LABELS[kind])}
        </span>
    );
}

export function chipClass(selected: boolean, urgent = false): string {
    const tone = urgent
        ? selected
            ? 'border-danger bg-danger-tint font-semibold text-danger'
            : 'border-danger-border bg-white font-medium text-danger hover:bg-danger-faint'
        : selected
          ? 'border-primary bg-primary-tint font-semibold text-primary'
          : 'border-border bg-white font-medium text-text hover:bg-surface';

    return `flex h-[30px] items-center rounded-full border border-solid px-[14px] text-[13px] leading-4 whitespace-nowrap ${tone}`;
}
