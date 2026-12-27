import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { index } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { index as staffIndex } from '@/actions/App/Http/Controllers/StaffRosterController';
import { type PayForms, type PayState } from '../../components/staff/pay/model';
import { PayHeader } from '../../components/staff/pay/pay-header';
import { payStateLabel } from '../../components/staff/pay/pay-pill';
import { PayStats, type PayTotals } from '../../components/staff/pay/pay-stats';
import { PaymentDrawer } from '../../components/staff/pay/payment-drawer';
import { SalaryDialog } from '../../components/staff/pay/salary-dialog';
import {
    TeachersTable,
    type TeacherRow,
} from '../../components/staff/pay/teachers-table';
import { monthYear } from '../../components/staff/ui';
import { Select, outlineButtonClass } from '../../components/structure/ui';
import {
    FilterChips,
    TableEmptyState,
    TableToolbar,
    type FilterField,
} from '../../components/table/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t, tChoice } from '../../lib/i18n';

interface PtaTeachersProps {
    currency: string;
    month: string;
    months: string[];
    forms: PayForms;
    totals: PayTotals;
    teachers: TeacherRow[];
}

const STATES: PayState[] = [
    'unpaid',
    'partial',
    'uncounted',
    'paid',
    'no_salary',
];

function PtaTeachers({
    currency,
    month,
    months,
    forms,
    totals,
    teachers,
}: PtaTeachersProps) {
    const { can } = usePage<{ can: Record<string, boolean> }>().props;
    const [search, setSearch] = useState('');
    const [states, setStates] = useState<string[]>([]);
    const [paying, setPaying] = useState<TeacherRow | null>(null);
    const [setting, setSetting] = useState<TeacherRow | null>(null);

    const wanted = search.trim().toLocaleLowerCase();
    const listed = teachers.filter(
        (teacher) =>
            (states.length === 0 || states.includes(teacher.pay.state)) &&
            [teacher.name, ...teacher.subjects].some((text) =>
                text.toLocaleLowerCase().includes(wanted),
            ),
    );
    const fields: FilterField[] = [
        {
            kind: 'chips',
            key: 'state',
            label: t('Status'),
            options: STATES.map((state) => ({
                value: state,
                label: payStateLabel(state),
            })),
        },
    ];

    function filter(patch: Record<string, string | string[]>) {
        const next = patch.state ?? [];
        setStates(Array.isArray(next) ? next : next ? next.split(',') : []);
    }

    return (
        <div className="flex flex-col gap-6">
            <Head title={t('PTA teachers')} />
            <PayHeader
                title={t('PTA teachers')}
                meta={t(
                    'Teachers the school pays itself: their salaries and monthly payments',
                )}
                action={
                    teachers.length > 0 && (
                        <div className="w-[200px] max-w-full">
                            <Select
                                label={t('Month')}
                                value={month}
                                onChange={(value) =>
                                    router.get(
                                        index.url({ query: { month: value } }),
                                        {},
                                        {
                                            preserveState: true,
                                            preserveScroll: true,
                                        },
                                    )
                                }
                                options={months.map((value) => ({
                                    value,
                                    label: monthYear(value),
                                }))}
                            />
                        </div>
                    )
                }
            />

            {teachers.length === 0 ? (
                <div className="flex flex-col items-start gap-4 rounded-lg bg-surface p-6">
                    <div className="flex max-w-[560px] flex-col gap-1">
                        <p className="text-[15px] leading-5 font-semibold text-text">
                            {t('No PTA teachers yet')}
                        </p>
                        <p className="text-[13px] leading-[19px] text-text-muted">
                            {t(
                                'A teacher appears here when the employment type on their record is School-paid. Government employees are never listed.',
                            )}
                        </p>
                    </div>
                    {can['manage-staff'] && (
                        <Link
                            href={staffIndex.url()}
                            className={outlineButtonClass}
                        >
                            {t('Open Teachers & Staff')}
                        </Link>
                    )}
                </div>
            ) : (
                <>
                    <PayStats totals={totals} currency={currency} />
                    <div className="flex flex-col gap-3">
                        <TableToolbar
                            searchLabel={t('Search PTA teachers')}
                            searchPlaceholder={t('A name or a subject')}
                            search={search}
                            onSearch={setSearch}
                            filterTitle={t('Filter PTA teachers')}
                            fields={fields}
                            values={{ state: states }}
                            onFilter={filter}
                            countLabel={tChoice(
                                '{0} no teachers|{1} :count teacher|[2,*] :count teachers',
                                listed.length,
                            )}
                            total={listed.length}
                        />
                        <FilterChips
                            fields={fields}
                            values={{ state: states }}
                            onFilter={filter}
                        />
                    </div>
                    {listed.length === 0 ? (
                        <div className="rounded-lg border border-solid border-border">
                            <TableEmptyState>
                                {t(
                                    'No PTA teacher matches. Try another name, or clear the filters.',
                                )}
                            </TableEmptyState>
                        </div>
                    ) : (
                        <TeachersTable
                            teachers={listed}
                            currency={currency}
                            onPay={setPaying}
                            onSetSalary={setSetting}
                        />
                    )}
                </>
            )}

            {paying && (
                <PaymentDrawer
                    teacher={paying}
                    pay={paying.pay}
                    forms={forms}
                    currency={currency}
                    onClose={() => setPaying(null)}
                />
            )}
            {setting && (
                <SalaryDialog
                    teacher={setting}
                    terms={setting.terms}
                    forms={forms}
                    currency={currency}
                    onClose={() => setSetting(null)}
                />
            )}
        </div>
    );
}

export default withAppShell(PtaTeachers);
