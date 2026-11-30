// Money arrives as integer minor units (CLAUDE.md); convert only for display.

export const formatAmount = (minor: number) => (minor / 100).toFixed(2);

/** "12.5" -> 1250, without floating point math. Null when not a valid amount. */
export const toMinor = (amount: string): number | null => {
    const match = amount.trim().match(/^(\d+)(?:\.(\d{1,2}))?$/);

    return match ? Number(match[1]) * 100 + Number((match[2] ?? '').padEnd(2, '0')) : null;
};

/** "12.50 ILS" */
export const money = (minor: number, currency: string) => `${formatAmount(minor)} ${currency}`;

/** "₪12.50" */
export const symbolMoney = (minor: number, symbol: string) => `${symbol}${formatAmount(minor)}`;
