import { Link } from '@inertiajs/react';
import { change } from '@/actions/App/Http/Controllers/SeriesChangeController';
import { t } from '../../../lib/i18n';
import { ErrorText, capsLabelClass } from '../../structure/ui';
import { SeriesChips } from '../ui';
import { type RegisterOne } from './model';

/** Step 1: the series the student follows. */
export function SeriesChoice({ registration }: { registration: RegisterOne }) {
    const { level, series, student, seriesId, chooseSeries, errors } =
        registration;
    const registered = series.find(
        (option) => option.id === student?.series_id,
    );

    return (
        <section className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                <p className={capsLabelClass}>
                    {registered ? t('Series') : t('1 · Choose a series')}
                </p>
                {registered && student && (
                    <Link
                        href={change.url(student.id)}
                        className="text-[13px] leading-4 font-medium text-primary hover:underline"
                    >
                        {t('Change series')}
                    </Link>
                )}
            </div>
            {series.length === 0 ? (
                <p className="text-[13px] leading-[19px] text-warning">
                    {t(
                        ':level has no series yet. Add them under Series setup.',
                        { level: level.name },
                    )}
                </p>
            ) : (
                <SeriesChips
                    series={registered ? [registered] : series}
                    value={seriesId}
                    labelled
                    onChange={chooseSeries}
                />
            )}
            <ErrorText message={errors.series_id} />
        </section>
    );
}
