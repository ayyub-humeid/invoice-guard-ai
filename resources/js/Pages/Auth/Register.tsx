import { useEffect } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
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

export default function Register({ flash }: PageProps) {
    const t = useTranslate();
    const { data, setData, post, processing, errors, reset } = useForm({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    useEffect(() => () => reset('password', 'password_confirmation'), []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/register');
    };

    return (
        <div className="flex min-h-screen flex-col lg:flex-row rtl:lg:flex-row-reverse">
            <Head title={`${t('auth.register')} — Invoice Guard`} />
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
                                {t('auth.register')}
                            </h2>
                            <p className="mt-1.5 text-sm text-secondary">
                                {t('auth.register_desc')}
                            </p>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            <div className="space-y-1.5">
                                <Label htmlFor="name">{t('auth.name')}</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    value={data.name}
                                    autoComplete="name"
                                    autoFocus
                                    onChange={(e) => setData('name', e.target.value)}
                                    className="h-11 text-start"
                                    required
                                />
                                {errors.name && <p className="text-xs text-danger">{errors.name}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="email">{t('auth.email')}</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    name="email"
                                    value={data.email}
                                    autoComplete="username"
                                    onChange={(e) => setData('email', e.target.value)}
                                    dir="ltr"
                                    className="h-11 text-start"
                                    required
                                />
                                {errors.email && <p className="text-xs text-danger">{errors.email}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password">{t('auth.password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    value={data.password}
                                    autoComplete="new-password"
                                    onChange={(e) => setData('password', e.target.value)}
                                    dir="ltr"
                                    className="h-11 text-start"
                                    required
                                />
                                {errors.password && <p className="text-xs text-danger">{errors.password}</p>}
                            </div>

                            <div className="space-y-1.5">
                                <Label htmlFor="password_confirmation">{t('auth.confirm_password')}</Label>
                                <Input
                                    id="password_confirmation"
                                    type="password"
                                    name="password_confirmation"
                                    value={data.password_confirmation}
                                    autoComplete="new-password"
                                    onChange={(e) => setData('password_confirmation', e.target.value)}
                                    dir="ltr"
                                    className="h-11 text-start"
                                    required
                                />
                                {errors.password_confirmation && (
                                    <p className="text-xs text-danger">{errors.password_confirmation}</p>
                                )}
                            </div>

                            <Button type="submit" className="h-11 w-full text-sm" disabled={processing}>
                                {processing ? t('auth.registering') : t('auth.register')}
                            </Button>

                            {/* Divider */}
                            <div className="relative py-1">
                                <div className="absolute inset-0 flex items-center" aria-hidden>
                                    <div className="w-full border-t border-border" />
                                </div>
                                <div className="relative flex justify-center">
                                    <span className="bg-surface px-3 text-xs text-muted">
                                        {t('auth.or_continue_with')}
                                    </span>
                                </div>
                            </div>

                            <Button
                                type="button"
                                variant="outline"
                                className="h-11 w-full gap-2.5"
                                onClick={() => { window.location.href = '/auth/google'; }}
                            >
                                <svg viewBox="0 0 24 24" className="h-4.5 w-4.5" aria-hidden>
                                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4" />
                                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853" />
                                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05" />
                                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335" />
                                </svg>
                                Google
                            </Button>

                            <p className="text-center text-sm text-secondary">
                                {t('auth.already_have_account')}{' '}
                                <Link href="/login" className="font-semibold text-primary hover:text-gold">
                                    {t('auth.login')}
                                </Link>
                            </p>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    );
}
