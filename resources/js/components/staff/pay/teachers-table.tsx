import { Link, router, usePage } from '@inertiajs/react';
import { show } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { t } from '../../../lib/i18n';
import { figure } from '../../fees/ui';
import { capsLabelClass } from '../../structure/ui';
import { tableRowClass } from '../../table/ui';
import { Avatar } from '../ui';
import {
    type PayMonth,
    type PtaTeacher,
    canPay,
    nextSalaryText,
    salaryText,
} from './model';
import { PayPill } from './pay-pill';

export type TeacherRow = PtaTeacher & { pay: PayMonth };

const columns =
    'lg:grid lg:grid-cols-[minmax(0,1fr)_180px_96px_96px_132px_132px] lg:items-center lg:gap-4';

function dash(value: number | null, show = true): string {
    return value === null || !show ? '—' : figure(value);
}

/** One row per PTA teacher: salary, and the month's pay. Cards on a phone. */
export function TeachersTable({
    teachers,
    currency,
    onPay,
    onSetSalary,
}: {
    teachers: TeacherRow[];
    currency: string;
    onPay: (teacher: TeacherRow) => void;
    onSetSalary: (teacher: TeacherRow) => void;
}) {
    const { can } = usePage<{ can: Record<string, boolean> }>().props;

    return (
        <div className="flex flex-col rounded-lg border border-solid border-border">
            <div
                className={`hidden h-9 rounded-t-lg border-b border-solid border-border bg-surface px-4 ${columns} ${capsLabelClass}`}
            >
                <span>{t('Teacher')}</span>
                <span>{t('Salary')}</span>
                <span className="text-right">{t('Paid')}</span>
                <span className="text-right">{t('Still owed')}</span>
                <span>{t('Status')}</span>
                <span />
            </div>
            {teachers.map((teacher, position) => {
                const { pay, terms } = teacher;
                const known = pay.salary !== null;

                return (
                    <div
                        key={teacher.id}
                        onClick={() => router.visit(show.url(teacher.id))}
                        className={`flex cursor-pointer flex-col gap-3 border-b border-solid border-border px-4 py-3 last:rounded-b-lg last:border-b-0 ${position === 0 ? 'rounded-t-lg lg:rounded-t-none' : ''} ${columns} ${tableRowClass({ index: position, interactive: true })}`}
                    >
                        <div className="flex min-w-0 items-center gap-3">
                            <Avatar
                                initials={teacher.initials}
                                photoUrl={teacher.photo_url}
                                size={36}
                            />
                            <div className="flex min-w-0 flex-1 flex-col">
                                <Link
                                    href={show.url(teacher.id)}
                                    onClick={(event) => event.stopPropagation()}
                                    className="truncate text-[14px] leading-[1.35] font-semibold text-text hover:underline"
                                >
                                    {teacher.name}
                                </Link>
                                <span className="truncate text-[13px] leading-[1.35] text-text-muted">
                                    {teacher.is_pta
                                        ? teacher.subjects.join(', ') ||
                                          t('No subjects yet')
                                        : t('No longer school-paid')}
                                </span>
                            </div>
                            <span className="lg:hidden">
                                <PayPill state={pay.state} />
                            </span>
                        </div>
                        <div className="flex min-w-0 flex-col">
                            <span
                                className={`text-[14px] leading-[1.35] ${known ? 'text-text' : 'text-text-muted'}`}
                            >
                                {pay.salary
                                    ? salaryText(pay.salary, currency)
                                    : t('Not set')}
                            </span>
                            {pay.periods !== null && (
                                <span className="text-[12px] leading-[1.35] text-text-muted">
                                    {t(':count periods this month', {
                                        count: pay.periods,
                                    })}
                                </span>
                            )}
                            {terms.next && (
                                <span className="text-[12px] leading-[1.35] text-text-muted">
                                    {t('Then :salary', {
                                        salary: nextSalaryText(
                                            terms.next,
                                            currency,
                                        ),
                                    })}
                                </span>
                            )}
                        </div>
                        <div className="flex gap-6 lg:contents">
                            <span className="flex flex-col lg:block lg:text-right">
                                <span className="text-[12px] text-text-muted lg:hidden">
                                    {t('Paid')}
                                </span>
                                <span className="font-mono text-[13px] leading-5 text-text">
                                    {dash(pay.paid, known)}
                                </span>
                            </span>
                            <span className="flex flex-col lg:block lg:text-right">
                                <span className="text-[12px] text-text-muted lg:hidden">
                                    {t('Still owed')}
                                </span>
                                <span
                                    className={`font-mono text-[13px] leading-5 ${pay.owed > 0 ? 'text-warning-text' : 'text-text-muted'}`}
                                >
                                    {dash(pay.owed, pay.due !== null)}
                                </span>
                            </span>
                        </div>
                        <span className="hidden lg:flex">
                            <PayPill state={pay.state} />
                        </span>
                        <span className="flex empty:hidden lg:justify-end lg:empty:flex">
                            {canPay(teacher, pay) ? (
                                <button
                                    type="button"
                                    onClick={(event) => {
                                        event.stopPropagation();
                                        onPay(teacher);
                                    }}
                                    className={actionClass}
                                >
                                    {t('Record payment')}
                                </button>
                            ) : pay.state === 'no_salary' &&
                              teacher.is_pta &&
                              can['set-salaries'] ? (
                                <button
                                    type="button"
                                    onClick={(event) => {
                                        event.stopPropagation();
                                        onSetSalary(teacher);
                                    }}
                                    className={actionClass}
                                >
                                    {t('Set salary')}
                                </button>
                            ) : null}
                        </span>
                    </div>
                );
            })}
        </div>
    );
}

const actionClass =
    'flex h-9 w-full items-center justify-center rounded-md border border-solid border-border bg-white px-3 text-[13px] leading-4 font-medium whitespace-nowrap text-primary hover:bg-primary-tint lg:h-8 lg:w-auto';
