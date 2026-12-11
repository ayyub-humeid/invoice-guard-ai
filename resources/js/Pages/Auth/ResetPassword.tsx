import { useEffect } from 'react';
import { Head, useForm } from '@inertiajs/react';
import { FileCheck, Package, ShieldCheck } from 'lucide-react';
import { Button } from '@/Components/ui/Button';
import { Input } from '@/Components/ui/Input';
import { Label } from '@/Components/ui/Label';
import { useTranslate } from '@/lib/useTranslate';
import { LanguageToggle } from '@/Components/LanguageToggle';
import { FlashMessage } from '@/Components/FlashMessage';
import type { PageProps } from '@/types';

interface Props extends PageProps {
    email: string;
    token: string;
}

const features = [
    { key: 'feature_match', icon: FileCheck },
    { key: 'feature_flag', icon: ShieldCheck },
    { key: 'feature_track', icon: Package },
] as const;

export default function ResetPassword({ email, token, flash }: Props) {
    const t = useTranslate();
    const { data, setData, post, processing, errors, reset } = useForm({
        token,
        email,
        password: '',
        password_confirmation: '',
    });

    useEffect(() => () => reset('password', 'password_confirmation'), []);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        post('/reset-password');
    };

    return (
        <div className="flex min-h-screen flex-col lg:flex-row rtl:lg:flex-row-reverse">
            <Head title={`${t('auth.reset_password')} — Invoice Guard`} />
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
                                {t('auth.reset_password')}
                            </h2>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            <input type="hidden" name="email" value={data.email} />

                            <div className="space-y-1.5">
                                <Label htmlFor="password">{t('auth.password')}</Label>
                                <Input
                                    id="password"
                                    type="password"
                                    name="password"
                                    value={data.password}
                                    autoComplete="new-password"
                                    autoFocus
                                    onChange={(e) => setData('password', e.target.value)}
                                    dir="ltr"
                                    className="h-11 text-start"
                                    required
                                />
                                {errors.password && (
                                    <p className="text-xs text-danger">{errors.password}</p>
                                )}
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

                            <Button
                                type="submit"
                                className="h-11 w-full text-sm"
                                disabled={processing}
                            >
                                {processing ? t('auth.resetting') : t('auth.reset_password')}
                            </Button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    );
}
