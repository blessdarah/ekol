import { t } from '../../../lib/i18n';
import { type StructureLevels } from './model';

/** Compact sidebar list of levels; clicking selects the level shown in the main panel. */
export function LevelsTable({ structure }: { structure: StructureLevels }) {
    const { levels, level, setSelectedId } = structure;

    return (
        <div className="shrink-0 lg:w-[260px]">
            <div className="flex flex-col gap-[2px] rounded-lg bg-surface p-[6px]">
                {levels.map((option) => {
                    const active = option.id === level?.id;

                    return (
                        <button
                            key={option.id}
                            type="button"
                            aria-pressed={active}
                            onClick={() => setSelectedId(option.id)}
                            className={`flex h-[38px] shrink-0 items-center gap-[10px] rounded-md px-[10px] text-left ${
                                active
                                    ? 'bg-primary-tint'
                                    : 'hover:bg-white'
                            }`}
                        >
                            <span
                                className={`min-w-0 flex-1 truncate text-[14px] leading-[18px] ${
                                    active
                                        ? 'font-semibold text-primary'
                                        : 'font-medium text-text'
                                }`}
                            >
                                {option.name}
                            </span>
                            <span className="shrink-0 font-mono text-[12px] leading-4 text-text-muted">
                                {option.classes.length} {t('cls')} · {option.students}
                            </span>
                        </button>
                    );
                })}
            </div>
        </div>
    );
}
