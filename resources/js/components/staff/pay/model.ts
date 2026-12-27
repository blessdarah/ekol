import { figure } from '../../fees/ui';
import { t } from '../../../lib/i18n';
import { monthYear } from '../ui';

export interface Salary {
    basis: 'monthly' | 'per_period';
    amount: number;
    starts_month: string;
}

/** What a teacher earns now, what is set to follow, and the last month paid. */
export interface SalaryTerms {
    current: Salary | null;
    next: Salary | null;
    last_paid_month: string | null;
}

export interface PayForms {
    thisMonth: string;
    startMonths: string[];
    today: string;
    methods: { value: string; label: string }[];
}

export type PayState =
    | 'no_salary'
    | 'uncounted'
    | 'unpaid'
    | 'partial'
    | 'paid';

export interface SalaryPayment {
    id: string;
    amount: number;
    method: string;
    reference: string | null;
    paid_on: string;
    by: string | null;
}

export interface PayMonth {
    month: string;
    salary: Salary | null;
    periods: number | null;
    /** Lessons with a submitted teaching log, as a guide to the count. */
    logged: number;
    due: number | null;
    paid: number;
    owed: number;
    state: PayState;
    payments: SalaryPayment[];
}

export interface PtaTeacher {
    id: string;
    name: string;
    initials: string;
    photo_url: string | null;
    role_label: string;
    subjects: string[];
    /** False for someone the school paid before and no longer does. */
    is_pta: boolean;
    terms: SalaryTerms;
}

export function money(amount: number, currency: string): string {
    return `${figure(amount)} ${currency}`;
}

/** "75,000 XAF a month", "1,500 XAF a period". */
export function salaryText(salary: Salary, currency: string): string {
    const amount = money(salary.amount, currency);

    return salary.basis === 'monthly'
        ? t(':amount a month', { amount })
        : t(':amount a period', { amount });
}

/** The salary set to follow the current one, in words. */
export function nextSalaryText(next: Salary, currency: string): string {
    return t(':salary from :month', {
        salary: salaryText(next, currency),
        month: monthYear(next.starts_month),
    });
}

/** Whether a payment can be recorded for the month. */
export function canPay(teacher: PtaTeacher, pay: PayMonth): boolean {
    return (
        teacher.is_pta && ['uncounted', 'unpaid', 'partial'].includes(pay.state)
    );
}
