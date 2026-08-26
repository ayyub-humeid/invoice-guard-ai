import { usePage } from '@inertiajs/react';
import type { PageProps } from '@/types';

/**
 * A simple hook for translating keys from the shared Inertia `translations` object.
 * Supports dot notation: `t('vendors.title')`
 */
export function useTranslate() {
    const { translations } = usePage<PageProps>().props;

    return (key: string, replace?: Record<string, string | number>): string => {
        let translation = key.split('.').reduce((obj: any, i) => (obj ? obj[i] : null), translations);

        if (typeof translation !== 'string') {
            return key;
        }

        if (replace) {
            Object.entries(replace).forEach(([k, v]) => {
                translation = translation.replace(new RegExp(`:${k}`, 'g'), String(v));
            });
        }

        return translation;
    };
}
