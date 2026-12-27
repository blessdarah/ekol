/** The brand name, written with the pencil through its ø. */
export default function BrandLogo({
    onDark = false,
    className = 'h-6',
}: {
    onDark?: boolean;
    className?: string;
}) {
    return (
        <svg
            viewBox="4 8 195 74"
            preserveAspectRatio="xMinYMid meet"
            role="img"
            aria-label="ekøl"
            xmlns="http://www.w3.org/2000/svg"
            className={`w-auto shrink-0 ${className}`}
        >
            <path
                fillRule="evenodd"
                className={onDark ? 'fill-primary-soft' : 'fill-primary'}
                d="M30 30a26 26 0 0 1 26 26v5.5H17.1A14.2 14.2 0 0 0 39.6 66.8l8.6 8.2A26 26 0 1 1 30 30ZM17.2 51.2h25.6a13.9 13.9 0 0 0-25.6 0ZM66 8h12v42l19-20h15.5L91.2 52.8 114 82H99.2L82.8 61.2 78 66.2V82H66ZM170.24 44.35A26 26 0 0 1 135.35 79.24L144.60 70.00A14.2 14.2 0 0 0 161.00 53.60ZM158.65 32.76A26 26 0 0 0 123.76 67.65L133.00 58.40A14.2 14.2 0 0 1 149.40 42.00ZM187 8h12v74h-12Z"
            />
            <path
                className={onDark ? 'fill-brand-accent' : 'fill-success'}
                d="M164.82 31.11Q166.80 29.13 168.78 31.11L171.89 34.22Q173.87 36.20 171.89 38.18L133.56 76.51L121.90 81.10L126.49 69.44Z"
            />
        </svg>
    );
}
