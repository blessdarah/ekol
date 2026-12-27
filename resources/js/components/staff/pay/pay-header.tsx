import { usePage } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { index } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { index as staffIndex } from '@/actions/App/Http/Controllers/StaffRosterController';
import { t } from '../../../lib/i18n';
import { type Crumb } from '../../shell/breadcrumbs';
import SharedPageHeader from '../../shell/page-header';

/** The trail starts at the staff list only for those who may open it. */
export function PayHeader({
    teacher,
    title,
    meta,
    action,
}: {
    /** The teacher whose page this is; omit on the list. */
    teacher?: string;
    title: string;
    meta?: ReactNode;
    action?: ReactNode;
}) {
    const { can } = usePage<{ can: Record<string, boolean> }>().props;
    const trail: Crumb[] = [
        ...(can['manage-staff']
            ? [{ label: t('Teachers & Staff'), href: staffIndex.url() }]
            : []),
        { label: t('PTA teachers'), href: index.url() },
        ...(teacher ? [{ label: teacher }] : []),
    ];

    return (
        <SharedPageHeader
            root={trail[0]}
            trail={trail.slice(1)}
            title={title}
            meta={meta}
            action={action}
        />
    );
}
