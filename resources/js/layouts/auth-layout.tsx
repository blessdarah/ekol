import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import Stepper, { type Step } from '../components/auth/stepper';
import BrandLogo from '../components/brand-logo';
import LanguageSwitch from '../components/shell/language-switch';
import Toasts from '../components/shell/toasts';
import { useT } from '../lib/i18n';

function PrivacyNote() {
    const t = useT();

    return (
        <div className="flex flex-col gap-2">
            <p className="text-xs font-semibold tracking-[0.06em] text-text-muted uppercase">
                {t('Private by default')}
            </p>
            <p className="text-[14px] leading-[1.55] text-text">
                {t(
                    'Every school gets its own workspace. Student, fee and marks records are never shared between schools.',
                )}
            </p>
        </div>
    );
}

export type BrandMiddle =
    | { variant: 'stepper'; steps: Step[]; active: number }
    | { variant: 'statement'; title: string; body: string }
    | { variant: 'identity'; initials: string; name: string; address: string };

export default function AuthLayout({
    middle,
    topbar,
    children,
}: {
    middle: BrandMiddle;
    topbar?: ReactNode;
    children: ReactNode;
}) {
    const t = useT();

    return (
        <div className="flex min-h-screen flex-col bg-bg font-auth text-text antialiased lg:flex-row">
            <Toasts />
            <div className="flex items-center justify-between border-b border-border bg-surface px-5 py-4 lg:hidden">
                <BrandLogo />
                <LanguageSwitch />
            </div>
            <aside className="hidden w-[440px] shrink-0 flex-col justify-between border-r border-border bg-surface px-12 py-10 lg:flex">
                <div className="flex flex-col gap-12">
                    <BrandLogo />
                    {middle.variant === 'stepper' && (
                        <Stepper steps={middle.steps} active={middle.active} />
                    )}
                    {middle.variant === 'statement' && (
                        <div className="flex max-w-[320px] flex-col gap-2">
                            <p className="font-display text-[20px] leading-[1.3] font-bold text-text">
                                {t(middle.title)}
                            </p>
                            <p className="text-[14px] leading-[1.55] text-text-muted">
                                {t(middle.body)}
                            </p>
                        </div>
                    )}
                    {middle.variant === 'identity' && (
                        <div className="flex flex-col gap-4">
                            <span className="flex h-16 w-16 items-center justify-center rounded-xl bg-primary font-display text-[24px] font-extrabold text-white">
                                {middle.initials}
                            </span>
                            <p className="font-display text-[28px] leading-[1.2] font-bold text-text">
                                {middle.name}
                            </p>
                            <p className="font-mono text-[13px] text-text-muted">
                                {middle.address}
                            </p>
                        </div>
                    )}
                </div>
                <div className="flex flex-col gap-6">
                    <PrivacyNote />
                    <LanguageSwitch />
                </div>
            </aside>
            <main className="flex flex-1 justify-center px-5 py-8 sm:px-8 sm:py-10">
                <div className="w-full max-w-[592px]">
                    {topbar && (
                        <div className="mb-6 flex justify-end text-[13px] sm:mb-10">
                            {topbar}
                        </div>
                    )}
                    {children}
                </div>
            </main>
        </div>
    );
}

export function TopBar({
    text,
    linkText,
    href,
}: {
    text: string;
    linkText: string;
    href: string;
}) {
    return (
        <p className="text-text-muted">
            {text}{' '}
            {/^(https?:)?\/\//.test(href) ? (
                // Another address, such as a school's own: a full page load.
                <a
                    href={href}
                    className="font-semibold text-text hover:underline"
                >
                    {linkText}
                </a>
            ) : (
                <Link
                    href={href}
                    className="font-semibold text-text hover:underline"
                >
                    {linkText}
                </Link>
            )}
        </p>
    );
}
