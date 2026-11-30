import { useTranslate } from '@/lib/useTranslate';

/** The translated unit name; units we have no translation for are shown as stored. */
export function useUomLabel() {
    const t = useTranslate();

    return (uom: string | null | undefined): string => {
        if (!uom) return '';
        const key = `uom.${uom.toLowerCase()}`;
        const label = t(key);

        return label === key ? uom : label;
    };
}
