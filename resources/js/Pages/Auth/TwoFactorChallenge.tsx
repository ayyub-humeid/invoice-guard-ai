import { useEffect, useRef, useState } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { FlashMessage } from '@/Components/FlashMessage';
import {
    Card, CardContent, CardDescription, CardHeader, CardTitle,
} from '@/Components/ui/Card';
import type { PageProps } from '@/types';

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
                recoveryCodeInput.current?.focus();
            } else {
                codeInput.current?.focus();
            }
        }, 100);
    };

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/two-factor-challenge');
    };

    return (
        <div className="min-h-screen flex flex-col md:flex-row rtl:flex-row-reverse bg-surface-nav text-on-nav overflow-hidden relative">
            <Head title={`${t('auth.two_factor') || 'Two-Factor Authentication'} - Invoice Guard`} />
            <FlashMessage flash={flash} />
            
            <div className="absolute top-4 end-4 z-50 bg-surface-raised rounded-md shadow-sm">
                <LanguageToggle />
            </div>

            {/* ── Left Side (Brand Message) ── */}
            <div className="hidden md:flex md:w-1/2 flex-col justify-center p-12 bg-surface-nav">
                <div className="max-w-md space-y-6">
                    <h1 className="text-4xl font-bold tracking-tight text-white leading-tight">
                        {t('auth.hero_title') || 'Welcome to Invoice Guard'}
                    </h1>
                    <p className="text-lg text-on-nav opacity-90 leading-relaxed">
                        {t('auth.hero_desc') || 'Your intelligent partner for invoice and contract management.'}
                    </p>
                </div>
            </div>

            {/* ── Right Side (Form) ── */}
            <div className="flex-1 flex items-center justify-center p-6 bg-surface">
                <div className="w-full max-w-sm">
                    <Card className="w-full shadow-lg border-border border">
                        <CardHeader className="space-y-2 pb-6">
                            <CardTitle className="text-2xl text-primary font-bold text-center">
                                {t('auth.two_factor') || 'Two-Factor Authentication'}
                            </CardTitle>
                            <CardDescription className="text-center text-secondary">
                                {!recovery
                                    ? (t('auth.two_factor_desc') || 'Please confirm access to your account by entering the authentication code provided by your authenticator application.')
                                    : (t('auth.two_factor_recovery_desc') || 'Please confirm access to your account by entering one of your emergency recovery codes.')}
                            </CardDescription>
                        </CardHeader>

                        <CardContent>
                            <form onSubmit={submit} className="space-y-4">
                                {!recovery ? (
                                    <div className="space-y-2">
                                        <Label htmlFor="code">{t('auth.code') || 'Code'}</Label>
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
                                            className="text-start tracking-widest text-center"
                                            required
                                        />
                                        {errors.code && (
                                            <p className="text-xs text-danger mt-1">{errors.code}</p>
                                        )}
                                    </div>
                                ) : (
                                    <div className="space-y-2">
                                        <Label htmlFor="recovery_code">{t('auth.recovery_code') || 'Recovery Code'}</Label>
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
                                            className="text-start tracking-widest text-center"
                                            required
                                        />
                                        {errors.recovery_code && (
                                            <p className="text-xs text-danger mt-1">{errors.recovery_code}</p>
                                        )}
                                    </div>
                                )}

                                <div className="flex items-center justify-end">
                                    <button
                                        type="button"
                                        className="text-sm text-gold hover:underline cursor-pointer"
                                        onClick={toggleRecovery}
                                    >
                                        {recovery ? (t('auth.use_auth_code') || 'Use an authentication code') : (t('auth.use_recovery_code') || 'Use a recovery code')}
                                    </button>
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full mt-6 h-10"
                                    disabled={processing}
                                >
                                    {processing ? t('auth.authenticating') || 'Authenticating...' : t('auth.login') || 'Log in'}
                                </Button>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    );
}
