import { useEffect } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { Checkbox } from '@/Components/ui/Checkbox';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { FlashMessage } from '@/Components/FlashMessage';
import {
    Card, CardContent, CardDescription, CardHeader, CardTitle,
} from '@/Components/ui/Card';
import type { PageProps } from '@/types';

interface Props extends PageProps {
    status?: string;
}

export default function Login({ status, flash }: Props) {
    const t = useTranslate();
    const { data, setData, post, processing, errors, reset } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    useEffect(() => {
        return () => {
            reset('password');
        };
    }, []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <div className="min-h-screen flex flex-col md:flex-row rtl:flex-row-reverse bg-surface-nav text-on-nav overflow-hidden relative">
            <Head title={`${t('auth.login')} - Invoice Guard`} />
            <FlashMessage flash={flash} />
            
            <div className="absolute top-4 end-4 z-50 bg-surface-raised rounded-md shadow-sm">
                <LanguageToggle />
            </div>

            {/* ── Left Side (Brand Message) ── */}
            <div className="hidden md:flex md:w-1/2 flex-col justify-center p-12 bg-surface-nav">
                <div className="max-w-md space-y-6">
                    <h1 className="text-4xl font-bold tracking-tight text-white leading-tight">
                        {t('auth.hero_title')}
                    </h1>
                    <p className="text-lg text-on-nav opacity-90 leading-relaxed">
                        {t('auth.hero_desc')}
                    </p>
                </div>
            </div>

            {/* ── Right Side (Form) ── */}
            <div className="flex-1 flex items-center justify-center p-6 bg-surface">
                <div className="w-full max-w-sm">
                    <Card className="w-full shadow-lg border-border border">
                        <CardHeader className="space-y-2 pb-6">
                            <CardTitle className="text-2xl text-primary font-bold text-center">
                                {t('auth.login')}
                            </CardTitle>
                            <CardDescription className="text-center text-secondary">
                                {t('auth.login_desc')}
                            </CardDescription>
                        </CardHeader>

                        <CardContent>
                            {status && (
                                <div className="mb-4 text-sm font-medium text-success text-center">
                                    {status}
                                </div>
                            )}

                            <form onSubmit={submit} className="space-y-4">
                                <div className="space-y-2">
                                    <Label htmlFor="email">{t('auth.email')}</Label>
                                    <Input
                                        id="email"
                                        type="email"
                                        name="email"
                                        value={data.email}
                                        autoComplete="username"
                                        autoFocus
                                        onChange={(e) => setData('email', e.target.value)}
                                        dir="ltr"
                                        className="text-start"
                                        required
                                    />
                                    {errors.email && (
                                        <p className="text-xs text-danger mt-1">{errors.email}</p>
                                    )}
                                </div>

                                <div className="space-y-2">
                                    <div className="flex items-center justify-between">
                                        <Label htmlFor="password">{t('auth.password')}</Label>
                                        <a href="/forgot-password" className="text-xs text-gold hover:underline">
                                            {t('auth.forgot_password')}
                                        </a>
                                    </div>
                                    <Input
                                        id="password"
                                        type="password"
                                        name="password"
                                        value={data.password}
                                        autoComplete="current-password"
                                        onChange={(e) => setData('password', e.target.value)}
                                        dir="ltr"
                                        className="text-start"
                                        required
                                    />
                                    {errors.password && (
                                        <p className="text-xs text-danger mt-1">{errors.password}</p>
                                    )}
                                </div>

                                <div className="flex items-center space-x-2 space-x-reverse pt-2">
                                    <Checkbox
                                        id="remember"
                                        name="remember"
                                        checked={data.remember}
                                        onCheckedChange={(checked) => setData('remember', checked)}
                                    />
                                    <Label htmlFor="remember" className="font-normal text-secondary cursor-pointer">
                                        {t('auth.remember')}
                                    </Label>
                                </div>

                                <Button
                                    type="submit"
                                    className="w-full mt-6 h-10"
                                    disabled={processing}
                                >
                                    {processing ? t('auth.logging_in') : t('auth.login')}
                                </Button>

                                <div className="relative my-4">
                                    <div className="absolute inset-0 flex items-center">
                                        <div className="w-full border-t border-border" />
                                    </div>
                                    <div className="relative flex justify-center text-sm">
                                        <span className="px-2 bg-surface text-secondary">
                                            {t('auth.or_continue_with') || 'Or continue with'}
                                        </span>
                                    </div>
                                </div>

                                <Button
                                    type="button"
                                    variant="outline"
                                    className="w-full h-10 flex items-center justify-center gap-2"
                                    onClick={() => window.location.href = '/auth/google'}
                                >
                                    <svg viewBox="0 0 24 24" className="h-5 w-5" fill="currentColor">
                                        <path
                                            d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"
                                            fill="#4285F4"
                                        />
                                        <path
                                            d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"
                                            fill="#34A853"
                                        />
                                        <path
                                            d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z"
                                            fill="#FBBC05"
                                        />
                                        <path
                                            d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z"
                                            fill="#EA4335"
                                        />
                                        <path d="M1 1h22v22H1z" fill="none" />
                                    </svg>
                                    Google
                                </Button>
                                
                                <div className="text-center mt-4 text-sm text-secondary">
                                    {t('auth.no_account') || "Don't have an account?"}{' '}
                                    <a href="/register" className="text-primary hover:underline font-medium">
                                        {t('auth.register') || 'Register'}
                                    </a>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </div>
    );
}
