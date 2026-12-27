import { Link } from '@inertiajs/react';
import { t } from '../../lib/i18n';
import { outlineButtonClass } from '../structure/ui';

/** Newer and older pages, when there is more than one. */
export function Pager({
    page,
    lastPage,
    href,
}: {
    page: number;
    lastPage: number;
    href: (page: number) => string;
}) {
    if (lastPage <= 1) {
        return null;
    }

    return (
        <nav
            aria-label={t('Pages')}
            className="flex items-center justify-between gap-4"
        >
            {page > 1 ? (
                <Link href={href(page - 1)} className={outlineButtonClass}>
                    {t('Newer')}
                </Link>
            ) : (
                <span />
            )}
            <span className="text-[13px] text-text-muted">
                {t('Page :page of :last', { page, last: lastPage })}
            </span>
            {page < lastPage ? (
                <Link href={href(page + 1)} className={outlineButtonClass}>
                    {t('Older')}
                </Link>
            ) : (
                <span />
            )}
        </nav>
    );
}
