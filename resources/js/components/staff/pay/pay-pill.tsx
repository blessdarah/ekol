import { t } from '../../../lib/i18n';
import { type PayState } from './model';

const STATES: Record<PayState, { label: string; pill: string }> = {
    paid: { label: 'Paid', pill: 'bg-success-tint text-success' },
    partial: { label: 'Part paid', pill: 'bg-warning-tint text-warning-text' },
    unpaid: { label: 'Not paid', pill: 'bg-warning-tint text-warning-text' },
    uncounted: {
        label: 'Periods to enter',
        pill: 'border border-solid border-border bg-surface text-text-muted',
    },
    no_salary: {
        label: 'No salary set',
        pill: 'border border-solid border-border bg-surface text-text-muted',
    },
};

export function payStateLabel(state: PayState): string {
    return t(STATES[state].label);
}

export function PayPill({ state }: { state: PayState }) {
    return (
        <span
            className={`flex h-6 shrink-0 items-center rounded-full px-[10px] text-[12px] leading-4 font-medium whitespace-nowrap ${STATES[state].pill}`}
        >
            {payStateLabel(state)}
        </span>
    );
}
