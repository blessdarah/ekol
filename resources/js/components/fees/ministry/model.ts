export interface MinistryReceiptRow {
    id: string;
    reference: string;
    national_matricule: string;
    amount: number;
    paid_on: string;
    status: 'to_check' | 'confirmed' | 'refused';
    reason: string | null;
    extra: number | null;
    has_scan: boolean;
    recorded_by: string | null;
    checked_by: string | null;
    receipt: { id: string; no: string | null } | null;
}

export const RECEIPT_STATES: Record<
    MinistryReceiptRow['status'],
    { label: string; pill: string }
> = {
    to_check: { label: 'To check', pill: 'bg-warning-tint text-warning-text' },
    confirmed: { label: 'Confirmed', pill: 'bg-success-tint text-success' },
    refused: { label: 'Refused', pill: 'bg-danger-tint text-danger' },
};
