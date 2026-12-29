/** The school's uploaded logo, or the first two letters of its code. */
export default function SchoolMark({
    school,
    className,
}: {
    school: { code: string; logo_url: string | null } | null;
    /** Its size, corners and letter size. */
    className: string;
}) {
    if (school?.logo_url) {
        return (
            <img
                src={school.logo_url}
                alt=""
                className={`shrink-0 border border-solid border-border bg-white object-contain p-[2px] ${className}`}
            />
        );
    }

    return (
        <span
            className={`flex shrink-0 items-center justify-center bg-primary font-display font-extrabold text-white ${className}`}
        >
            {school ? school.code.slice(0, 2).toUpperCase() : '··'}
        </span>
    );
}
