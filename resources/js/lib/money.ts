// Money arrives as integer minor units (CLAUDE.md); convert only for display.

export const formatAmount = (minor: number) => (minor / 100).toFixed(2);

/** "12.50 ILS" */
export const money = (minor: number, currency: string) => `${formatAmount(minor)} ${currency}`;

/** "₪12.50" */
export const symbolMoney = (minor: number, symbol: string) => `${symbol}${formatAmount(minor)}`;
