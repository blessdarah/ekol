import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import { index as seriesIndex } from '@/actions/App/Http/Controllers/SeriesController';
import { updateLevel } from '@/actions/App/Http/Controllers/LevelController';
import { storeClass } from '@/actions/App/Http/Controllers/SchoolClassController';
import { t } from '../../../lib/i18n';
import { tableRowClass } from '../../table/ui';
import {
    CYCLE_LABELS,
    ErrorText,
    LockIcon,
    SUBSYSTEM_LABELS,
    Toggle,
    capsLabelClass,
} from '../ui';
import { ClassEditor } from './class-editor';
import { type LevelProp, type LevelsProps, type RoomProp } from './model';

/** The selected level's details, series switch and classes — wide main content area. */
export function LevelPanel({
    level,
    hasYear,
    staff,
    rooms,
}: {
    level: LevelProp;
    hasYear: boolean;
    staff: LevelsProps['staff'];
    rooms: RoomProp[];
}) {
    const [editing, setEditing] = useState<string | null>(null);
    const [error, setError] = useState<string | null>(null);

    function toggleSeries(next: boolean) {
        router.patch(
            updateLevel.url(level.id),
            { uses_series: next },
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setError(null),
                onError: (failed) => setError(Object.values(failed)[0] ?? null),
            },
        );
    }

    function addClass() {
        router.post(
            storeClass.url(level.id),
            {},
            {
                preserveScroll: true,
                preserveState: true,
                onSuccess: () => setError(null),
                onError: (failed) => setError(Object.values(failed)[0] ?? null),
            },
        );
    }

    const noLead = level.class_teacher
        ? t('No class teacher yet')
        : t('No form master yet');

    const subtitle = [
        level.code,
        t(CYCLE_LABELS[level.cycle]),
        level.subsystem ? SUBSYSTEM_LABELS[level.subsystem] : null,
    ]
        .filter(Boolean)
        .join(' · ');

    return (
        <div className="min-w-0 flex-1">
            <div className="flex flex-col gap-6">
                {/* Level header */}
                <div className="flex flex-col gap-3">
                    <div className="flex flex-col gap-[2px]">
                        <h2 className="font-display text-[22px] leading-[28px] font-bold tracking-[-0.02em] text-text">
                            {level.name}
                        </h2>
                        {subtitle && (
                            <p className="text-[13px] leading-4 text-text-muted">
                                {subtitle}
                            </p>
                        )}
                    </div>

                    {/* Series toggle row */}
                    <div className="flex items-center gap-4">
                        <div className="flex items-center gap-2">
                            {!level.series_allowed && <LockIcon />}
                            <span className="text-[14px] leading-[18px] font-medium text-text">
                                {t('Uses series')}
                            </span>
                            <Toggle
                                checked={level.uses_series}
                                disabled={!level.series_allowed}
                                label={t(':level uses series', {
                                    level: level.name,
                                })}
                                onChange={toggleSeries}
                            />
                        </div>
                        {level.uses_series && (
                            <Link
                                href={seriesIndex.url({
                                    query: { level: level.id },
                                })}
                                className="flex items-center gap-1 text-[13px] leading-4 font-medium text-primary hover:underline"
                            >
                                {t('Manage series')}
                                <svg width="14" height="14" viewBox="0 0 24 24">
                                    <path
                                        d="M5 12h14M13 6l6 6-6 6"
                                        fill="none"
                                        stroke="currentColor"
                                        strokeWidth="2.2"
                                        strokeLinecap="round"
                                        strokeLinejoin="round"
                                    />
                                </svg>
                            </Link>
                        )}
                        {!level.series_allowed && (
                            <span className="text-[13px] leading-4 text-text-muted">
                                {t(
                                    'Only for high school levels in the GCE subsystem.',
                                )}
                            </span>
                        )}
                    </div>
                </div>

                {/* Classes section */}
                <div className="flex flex-col gap-[10px]">
                    <div className="flex items-baseline justify-between">
                        <p className={capsLabelClass}>
                            {t('Classes · :classes · :students students', {
                                classes: level.classes.length,
                                students: level.students,
                            })}
                        </p>
                        {hasYear && (
                            <button
                                type="button"
                                onClick={addClass}
                                className="text-[13px] leading-4 font-medium text-primary hover:underline"
                            >
                                {t('+ Add a class')}
                            </button>
                        )}
                    </div>
                    {level.classes.length > 0 ? (
                        <div className="flex flex-col overflow-clip rounded-lg border border-solid border-border">
                            {/* Table header */}
                            <div className="hidden items-center border-b border-solid border-border bg-surface px-4 py-2 text-[12px] leading-4 font-semibold tracking-[0.06em] text-text-muted uppercase sm:flex">
                                <span className="w-[160px] shrink-0">
                                    {t('Class')}
                                </span>
                                <span className="min-w-0 flex-1">
                                    {level.class_teacher
                                        ? t('Class teacher')
                                        : t('Form master')}
                                </span>
                                <span className="w-[160px] shrink-0">
                                    {t('Home room')}
                                </span>
                                <span className="w-[100px] shrink-0 text-right">
                                    {t('Students')}
                                </span>
                            </div>
                            {level.classes.map((item, position) =>
                                editing === item.id ? (
                                    <ClassEditor
                                        key={item.id}
                                        item={item}
                                        classTeacher={level.class_teacher}
                                        staff={staff}
                                        rooms={rooms}
                                        onClose={() => setEditing(null)}
                                    />
                                ) : (
                                    <button
                                        key={item.id}
                                        type="button"
                                        onClick={() => setEditing(item.id)}
                                        className={`flex items-center border-b border-solid border-border px-4 py-[10px] text-left last:border-b-0 hover:bg-surface ${tableRowClass(
                                            { index: position },
                                        )}`}
                                    >
                                        {/* Mobile layout */}
                                        <span className="flex min-w-0 flex-1 flex-col gap-[2px] sm:hidden">
                                            <span className="text-[14px] leading-[18px] font-medium text-text">
                                                {item.name}
                                            </span>
                                            <span
                                                className={`truncate text-[12px] leading-4 ${
                                                    item.form_master
                                                        ? 'text-text-muted'
                                                        : 'text-warning'
                                                }`}
                                            >
                                                {item.form_master ?? noLead} ·{' '}
                                                {item.home_room
                                                    ? t('Room :home_room', {
                                                          home_room:
                                                              item.home_room,
                                                      })
                                                    : t('No home room')}
                                            </span>
                                        </span>
                                        <span className="shrink-0 text-right font-mono text-[13px] leading-4 text-text sm:hidden">
                                            {item.students} / {item.capacity}
                                        </span>

                                        {/* Desktop table row */}
                                        <span className="hidden w-[160px] shrink-0 text-[14px] leading-[18px] font-medium text-text sm:inline">
                                            {item.name}
                                        </span>
                                        <span
                                            className={`hidden min-w-0 flex-1 truncate text-[14px] leading-[18px] sm:inline ${
                                                item.form_master
                                                    ? 'text-text'
                                                    : 'text-warning'
                                            }`}
                                        >
                                            {item.form_master ?? noLead}
                                        </span>
                                        <span
                                            className={`hidden w-[160px] shrink-0 truncate text-[14px] leading-[18px] sm:inline ${
                                                item.home_room
                                                    ? 'text-text'
                                                    : 'text-text-muted'
                                            }`}
                                        >
                                            {item.home_room
                                                ? t('Room :home_room', {
                                                      home_room: item.home_room,
                                                  })
                                                : t('No home room')}
                                        </span>
                                        <span className="hidden w-[100px] shrink-0 text-right font-mono text-[13px] leading-4 text-text sm:inline">
                                            {item.students} / {item.capacity}
                                        </span>
                                    </button>
                                ),
                            )}
                        </div>
                    ) : (
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {hasYear
                                ? t('No classes yet for this level.')
                                : t(
                                      'Classes belong to an academic year. Make a year active in School Setup first.',
                                  )}
                        </p>
                    )}
                    <ErrorText message={error} />
                    <p className="text-[13px] leading-[19px] text-text-muted">
                        {level.class_teacher
                            ? t(
                                  'Numbers are students out of seats. A class with students or timetable lessons cannot be removed; move them first. The class teacher takes every subject that no other teacher has.',
                              )
                            : t(
                                  'Numbers are students out of seats. A class with students or timetable lessons cannot be removed; move them first. The form master and home room are read by the timetable and report cards.',
                              )}
                    </p>
                </div>
            </div>
        </div>
    );
}
