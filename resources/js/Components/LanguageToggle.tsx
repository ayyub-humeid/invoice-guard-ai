import { usePage } from '@inertiajs/react';
import { ChevronDown } from 'lucide-react';
import type { PageProps } from '@/types';

export function LanguageToggle() {
    const { locale } = usePage<PageProps>().props;
    const nextLocale = locale === 'en' ? 'ar' : 'en';

    const current = locale === 'en'
        ? { flag: '🇬🇧', label: 'EN' }
        : { flag: '🇸🇦', label: 'عر' };

    const next = locale === 'en'
        ? { flag: '🇸🇦', label: 'عربية' }
        : { flag: '🇬🇧', label: 'English' };

    return (
        <a href={`/language/${nextLocale}`} className="lang-toggle">
            <span className="lang-flag" aria-hidden="true">{next.flag}</span>
            <span>{next.label}</span>
            <ChevronDown className="h-3 w-3 opacity-50 -me-0.5" />
        </a>
    );
}
