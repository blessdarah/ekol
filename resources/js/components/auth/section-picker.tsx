import { t } from '../../lib/i18n';
import { SECTION_LABELS } from '../structure/ui';

/** What a school with nursery or primary classes should know today. */
export function sectionNote(sections: string[]): string | null {
    const nursery = sections.includes('nursery');
    const primary = sections.includes('primary');

    if (nursery && primary) {
        return t(
            'For now, attendance is taken from the timetable, primary marks are out of 20, and nursery has no marks.',
        );
    }

    if (primary) {
        return t(
            'For now, attendance is taken from the timetable and primary marks are out of 20.',
        );
    }

    return nursery
        ? t(
              'For now, attendance is taken from the timetable, and nursery has no marks.',
          )
        : null;
}

/** The parts of a school: one or several of nursery, primary and secondary. */
export default function SectionPicker({
    value,
    onChange,
    name,
}: {
    value: string[];
    onChange: (value: string[]) => void;
    /** Set inside a plain form, so the choice is sent with it. */
    name?: string;
}) {
    return (
        <div
            role="group"
            aria-label={t('Sections')}
            className="flex flex-wrap gap-2"
        >
            {Object.entries(SECTION_LABELS).map(([section, label]) => {
                const selected = value.includes(section);

                return (
                    <label
                        key={section}
                        className={`flex h-9 grow cursor-pointer items-center justify-center gap-2 rounded-lg border border-solid px-3 text-[14px] leading-[18px] focus-within:outline-2 focus-within:outline-primary ${
                            selected
                                ? 'border-primary bg-primary-tint font-semibold text-primary'
                                : 'border-border font-medium text-text'
                        }`}
                    >
                        <input
                            type="checkbox"
                            name={name ? `${name}[]` : undefined}
                            value={section}
                            checked={selected}
                            onChange={() =>
                                onChange(
                                    selected
                                        ? value.filter((one) => one !== section)
                                        : [...value, section],
                                )
                            }
                            className="h-4 w-4 shrink-0 accent-primary outline-none"
                        />
                        {t(label)}
                    </label>
                );
            })}
        </div>
    );
}
