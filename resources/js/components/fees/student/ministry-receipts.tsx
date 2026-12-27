import { t } from '../../../lib/i18n';
import { ReceiptItem } from '../ministry/receipt-item';
import { figure } from '../ui';
import { type Invoice, type StudentFeesModel } from './model';

/** What the ministry is owed, and the receipts brought from its portal. */
export function MinistryReceipts({
    fees,
    invoice,
}: {
    fees: StudentFeesModel;
    invoice: Invoice;
}) {
    const { ministry, currency } = fees;

    return (
        <section className="flex flex-col gap-3">
            <h2 className="font-display text-[20px] leading-6 font-bold tracking-[-0.01em] text-text">
                {t('Ministry receipts')}
            </h2>
            <p className="text-[13px] leading-[19px] text-text-muted">
                {invoice.ministry.balance > 0
                    ? t(
                          ':balance of :due is still to be paid on the ministry’s portal.',
                          {
                              balance: `${figure(invoice.ministry.balance)} ${currency}`,
                              due: `${figure(invoice.ministry.due)} ${currency}`,
                          },
                      )
                    : t('The fees paid to the ministry are settled.')}
            </p>
            {ministry.receipts.length > 0 && (
                <ul className="flex flex-col border-t border-solid border-border">
                    {ministry.receipts.map((row) => (
                        <ReceiptItem
                            key={row.id}
                            row={row}
                            currency={currency}
                            portalUrl={ministry.portal_url}
                        />
                    ))}
                </ul>
            )}
        </section>
    );
}
