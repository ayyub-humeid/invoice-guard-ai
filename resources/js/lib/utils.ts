import { type ClassValue, clsx } from 'clsx';
import { twMerge } from 'tailwind-merge';

/** Merge Tailwind classes with conflict resolution. */
export function cn(...inputs: ClassValue[]) {
    return twMerge(clsx(inputs));
}

/**
 * Format integer minor units to a display-friendly decimal string.
 * 15000 → "150.00", 100 → "1.00"
 */
export function formatMoney(minorUnits: number, currency = 'SAR'): string {
    const value = minorUnits / 100;
    return new Intl.NumberFormat('ar-SA', {
        style: 'currency',
        currency,
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(value);
}

/**
 * Convert a display decimal (e.g. "150.00") to integer minor units (15000).
 * Used when sending money values from forms to the server.
 */
export function toMinorUnits(displayValue: string | number): number {
    const num = typeof displayValue === 'string' ? parseFloat(displayValue) : displayValue;
    return Math.round(num * 100);
}
