/** The school's uploaded logo, or the letters that stand in for it. */
export default function SchoolMark({
    logo,
    letters,
    className,
}: {
    logo: string | null | undefined;
    letters: string;
    /** Its size, corners and letter size. */
    className: string;
}) {
    if (logo) {
        return (
            <img
                src={logo}
                alt=""
                className={`shrink-0 border border-solid border-border bg-white object-contain p-[2px] ${className}`}
            />
        );
    }

    return (
        <span
            className={`flex shrink-0 items-center justify-center bg-primary font-display font-extrabold text-white ${className}`}
        >
            {letters}
        </span>
    );
}
