import { useTranslate } from '@/lib/useTranslate';

const columns = ['raw_text', 'matched_item', 'qty_uom', 'price_comparison'] as const;
const headClass = 'px-4 py-3 font-medium';

/** Column headings around the review rows. */
export function ReviewLinesTable({ children }: { children: React.ReactNode }) {
    const t = useTranslate();

    return (
        <div className="overflow-x-auto">
            <table className="w-full text-sm">
                <thead>
                    <tr className="border-b border-border text-xs uppercase tracking-wide text-muted">
                        <th className={`${headClass} text-start`}>#</th>
                        {columns.map((column) => (
                            <th key={column} className={`${headClass} text-start`}>{t(`review.${column}`)}</th>
                        ))}
                        <th className={`${headClass} text-start`}>{t('invoices.status')}</th>
                        <th className={`${headClass} text-end`}>{t('actions')}</th>
                    </tr>
                </thead>
                <tbody>{children}</tbody>
            </table>
        </div>
    );
}
