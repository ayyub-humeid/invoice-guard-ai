import { useRef, useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { FileCheck, Package, ShieldCheck } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { FlashMessage } from '@/Components/FlashMessage';
import type { PageProps } from '@/types';

const features = [
    { key: 'feature_match', icon: FileCheck },
    { key: 'feature_flag', icon: ShieldCheck },
    { key: 'feature_track', icon: Package },
] as const;

export default function TwoFactorChallenge({ flash }: PageProps) {
    const t = useTranslate();
    const [recovery, setRecovery] = useState(false);

    const { data, setData, post, processing, errors, reset } = useForm({
        code: '',
        recovery_code: '',
    });

    const recoveryCodeInput = useRef<HTMLInputElement>(null);
    const codeInput = useRef<HTMLInputElement>(null);

    const toggleRecovery = (e: React.MouseEvent) => {
        e.preventDefault();
        setRecovery(!recovery);
        reset();
        setTimeout(() => {
            if (recovery) {
                codeInput.current?.focus();
            } else {
                recoveryCodeInput.current?.focus();
            }
        }, 100);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/two-factor-challenge');
    };

    return (
        <div className="flex min-h-screen flex-col lg:flex-row rtl:lg:flex-row-reverse">
            <Head title={`${t('auth.two_factor')} — Invoice Guard`} />
            <FlashMessage flash={flash} />

            {/* ── Brand panel ── */}
            <div className="relative flex flex-col justify-between overflow-hidden bg-surface-nav px-6 py-8 lg:w-[46%] lg:px-12 lg:py-16">
                <svg
                    aria-hidden
                    className="pointer-events-none absolute inset-0 h-full w-full opacity-[0.04]"
                    preserveAspectRatio="none"
                    viewBox="0 0 800 800"
                >
                    <line x1="0" y1="200" x2="800" y2="200" stroke="#D4A056" strokeWidth="1" />
                    <line x1="0" y1="400" x2="800" y2="400" stroke="#D4A056" strokeWidth="1" />
                    <line x1="0" y1="600" x2="800" y2="600" stroke="#D4A056" strokeWidth="1" />
                    <line x1="200" y1="0" x2="200" y2="800" stroke="#D4A056" strokeWidth="1" />
                    <line x1="400" y1="0" x2="400" y2="800" stroke="#D4A056" strokeWidth="1" />
                    <line x1="600" y1="0" x2="600" y2="800" stroke="#D4A056" strokeWidth="1" />
                </svg>

                <div className="relative z-10">
                    <div className="mb-10 lg:mb-16">
                        <span className="text-xl font-bold tracking-tight lg:text-2xl">
                            <span className="text-white">Invoice</span>
                            <span className="mx-1.5 text-[8px] align-middle text-gold">●</span>
                            <span className="text-gold">Guard</span>
                        </span>
                    </div>

                    <div className="max-w-md space-y-5">
                        <h1 className="text-3xl font-bold leading-tight tracking-[-0.02em] text-white lg:text-[2.75rem] lg:leading-[1.15]">
                            {t('auth.hero_title')}
                        </h1>
                        <p className="text-base leading-relaxed text-on-nav/80 lg:text-lg">
                            {t('auth.hero_desc')}
                        </p>
                    </div>

                    <ul className="mt-10 space-y-4 lg:mt-14">
                        {features.map(({ key, icon: Icon }) => (
                            <li key={key} className="flex items-center gap-3">
                                <span className="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-gold/15">
                                    <Icon className="h-4 w-4 text-gold" />
                                </span>
                                <span className="text-sm font-medium text-on-nav/90">
                                    {t(`auth.${key}`)}
                                </span>
                            </li>
                        ))}
                    </ul>
                </div>

                <p className="relative z-10 mt-10 hidden text-xs text-on-nav/40 lg:block">
                    &copy; {new Date().getFullYear()} Invoice Guard
                </p>
            </div>

            {/* ── Form panel ── */}
            <div className="flex flex-1 flex-col bg-surface">
                <div className="flex justify-end px-6 py-4">
                    <LanguageToggle />
                </div>

                <div className="flex flex-1 items-center justify-center px-6 pb-12">
                    <div className="w-full max-w-[22rem]">
                        <div className="mb-8">
                            <h2 className="text-2xl font-bold text-primary">
                                {t('auth.two_factor')}
                            </h2>
                            <p className="mt-1.5 text-sm text-secondary">
                                {!recovery
                                    ? t('auth.two_factor_desc')
                                    : t('auth.two_factor_recovery_desc')}
                            </p>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            {!recovery ? (
                                <div className="space-y-1.5">
                                    <Label htmlFor="code">{t('auth.code')}</Label>
                                    <Input
                                        id="code"
                                        type="text"
                                        inputMode="numeric"
                                        name="code"
                                        value={data.code}
                                        autoFocus
                                        autoComplete="one-time-code"
                                        ref={codeInput}
                                        onChange={(e) => setData('code', e.target.value)}
                                        dir="ltr"
                                        className="h-11 text-center tracking-widest"
                                        required
                                    />
                                    {errors.code && (
                                        <p className="text-xs text-danger">{errors.code}</p>
                                    )}
                                </div>
                            ) : (
                                <div className="space-y-1.5">
                                    <Label htmlFor="recovery_code">{t('auth.recovery_code')}</Label>
                                    <Input
                                        id="recovery_code"
                                        type="text"
                                        name="recovery_code"
                                        value={data.recovery_code}
                                        autoFocus
                                        autoComplete="off"
                                        ref={recoveryCodeInput}
                                        onChange={(e) => setData('recovery_code', e.target.value)}
                                        dir="ltr"
                                        className="h-11 text-center tracking-widest"
                                        required
                                    />
                                    {errors.recovery_code && (
                                        <p className="text-xs text-danger">{errors.recovery_code}</p>
                                    )}
                                </div>
                            )}

                            <div className="flex items-center justify-end">
                                <button
                                    type="button"
                                    className="cursor-pointer text-sm font-medium text-gold hover:text-gold-hover"
                                    onClick={toggleRecovery}
                                >
                                    {recovery ? t('auth.use_auth_code') : t('auth.use_recovery_code')}
                                </button>
                            </div>

                            <Button
                                type="submit"
                                className="h-11 w-full text-sm"
                                disabled={processing}
                            >
                                {processing ? t('auth.authenticating') : t('auth.login')}
                            </Button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    );
}
