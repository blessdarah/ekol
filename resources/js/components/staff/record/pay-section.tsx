import { Link, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { show } from '@/actions/App/Http/Controllers/PtaTeacherController';
import { t } from '../../../lib/i18n';
import { nextSalaryText, salaryText } from '../pay/model';
import { SalaryDialog } from '../pay/salary-dialog';
import { monthYear, sectionLabelClass } from '../ui';
import { type RecordProps } from './model';
import { Row } from './row';

/** What the school pays a PTA teacher, and where to change it. */
export function PaySection({
    member,
    pay,
}: {
    member: RecordProps['member'];
    pay: NonNullable<RecordProps['pay']>;
}) {
    const { can } = usePage<{ can: Record<string, boolean> }>().props;
    const [setting, setSetting] = useState(false);
    const { currency, terms, forms } = pay;

    return (
        <section className="flex flex-col gap-2">
            <div className="flex items-baseline justify-between gap-3">
                <p className={sectionLabelClass}>{t('PTA teacher salary')}</p>
                {can['set-salaries'] && (
                    <button
                        type="button"
                        onClick={() => setSetting(true)}
                        className="text-[13px] leading-4 font-medium text-primary hover:underline"
                    >
                        {terms.current || terms.next
                            ? t('Change')
                            : t('Set salary')}
                    </button>
                )}
            </div>
            <dl className="flex flex-col">
                <Row label={t('Salary')} last={!terms.next}>
                    {terms.current ? (
                        <>
                            {salaryText(terms.current, currency)}
                            <span className="text-text-muted">
                                {' · '}
                                {t('since :month', {
                                    month: monthYear(
                                        terms.current.starts_month,
                                    ),
                                })}
                            </span>
                        </>
                    ) : (
                        t('Not set')
                    )}
                </Row>
                {terms.next && (
                    <Row label={t('Next salary')} last>
                        {nextSalaryText(terms.next, currency)}
                    </Row>
                )}
            </dl>
            <Link
                href={show.url(member.id)}
                className="self-start text-[13px] leading-[19px] font-medium text-primary hover:underline"
            >
                {t('See payments and salary history')}
            </Link>
            {setting && (
                <SalaryDialog
                    teacher={member}
                    terms={terms}
                    forms={forms}
                    currency={currency}
                    onClose={() => setSetting(false)}
                />
            )}
        </section>
    );
}
