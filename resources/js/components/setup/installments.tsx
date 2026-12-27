import { useState } from 'react';
import { updateInstallments } from '@/actions/App/Http/Controllers/SchoolScheduleController';
import { t } from '../../lib/i18n';
import {
    type YearProp,
    type TemplateProp,
    useAutosave,
    Zone,
    ZoneError,
} from './shared';
import { InstallmentsDialog } from './installments-dialog';

export function InstallmentsZone({
    year,
    templates,
}: {
    year: YearProp | null;
    templates: TemplateProp[];
}) {
    const { data, save, error } = useAutosave(
        updateInstallments.url(year ? { query: { year: year.id } } : undefined),
        { templates },
        (props) => ({ templates: props.templates }),
    );
    const [open, setOpen] = useState(false);
    const rows = data.templates;

    const summary =
        rows.length === 0
            ? t('No installments set')
            : t(':count installments', { count: rows.length }) +
              ' · ' +
              rows.map((r) => `${r.percent}%`).join(' / ');

    return (
        <Zone
            title={t('Fee installments')}
            desc={t(
                'Applies to every student. Partial payments fill the oldest installment first.',
            )}
        >
            <div className="flex items-center justify-between gap-3">
                <span className="text-[13px] leading-4 text-text">
                    {summary}
                </span>
                <button
                    type="button"
                    disabled={!year}
                    onClick={() => setOpen(true)}
                    className="flex h-9 items-center justify-center rounded-md border border-solid border-border bg-white px-4 text-[13px] leading-4 font-medium text-text hover:bg-surface disabled:opacity-50"
                >
                    {t('Manage installments')}
                </button>
            </div>
            {open && (
                <InstallmentsDialog
                    year={year}
                    rows={rows}
                    onSave={(next) => {
                        save({ templates: next });
                        setOpen(false);
                    }}
                    onClose={() => setOpen(false)}
                />
            )}
            <ZoneError
                message={
                    !year
                        ? 'Create an academic year to set installments.'
                        : error
                }
            />
        </Zone>
    );
}
