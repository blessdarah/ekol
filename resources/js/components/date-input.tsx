import { useEffect, useId, useRef, useState } from 'react';
import { t } from '../lib/i18n';
import { longDate, MONTHS, shortDate } from './setup/shared';

const CALENDAR_DAYS = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];

interface CalendarDay {
    iso: string;
    day: number;
    inMonth: boolean;
    isToday: boolean;
    isSelected: boolean;
    isDisabled: boolean;
}

function buildCalendar(
    year: number,
    month: number,
    selected: string,
    today: string,
    min?: string,
    max?: string,
): CalendarDay[] {
    const first = new Date(year, month, 1);
    // Monday = 0, Sunday = 6
    const startDay = (first.getDay() + 6) % 7;
    const daysInMonth = new Date(year, month + 1, 0).getDate();
    const totalCells = Math.ceil((startDay + daysInMonth) / 7) * 7;
    const days: CalendarDay[] = [];

    for (let i = 0; i < totalCells; i++) {
        const date = new Date(year, month, 1 - startDay + i);
        const iso = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;

        days.push({
            iso,
            day: date.getDate(),
            inMonth: date.getMonth() === month && date.getFullYear() === year,
            isToday: iso === today,
            isSelected: iso === selected,
            isDisabled: (!!min && iso < min) || (!!max && iso > max),
        });
    }

    return days;
}

function todayISO(): string {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}-${String(now.getDate()).padStart(2, '0')}`;
}

interface DateInputProps {
    value: string;
    onChange: (iso: string) => void;
    'aria-label'?: string;
    min?: string;
    max?: string;
    size?: 'compact' | 'standard';
    className?: string;
    placeholder?: string;
    disabled?: boolean;
    name?: string;
}

export function DateInput({
    value,
    onChange,
    'aria-label': ariaLabel,
    min,
    max,
    size = 'standard',
    className = '',
    placeholder,
    disabled = false,
    name,
}: DateInputProps) {
    const [open, setOpen] = useState(false);
    const initial = value
        ? {
              year: Number(value.slice(0, 4)),
              month: Number(value.slice(5, 7)) - 1,
          }
        : { year: new Date().getFullYear(), month: new Date().getMonth() };
    const [viewYear, setViewYear] = useState(initial.year);
    const [viewMonth, setViewMonth] = useState(initial.month);
    const box = useRef<HTMLDivElement>(null);
    const trigger = useRef<HTMLButtonElement>(null);
    const popupRef = useRef<HTMLDivElement>(null);
    const id = useId();
    const [pos, setPos] = useState<{
        top: number;
        left: number;
        above: boolean;
    }>({
        top: 0,
        left: 0,
        above: false,
    });

    const today = todayISO();
    const days = buildCalendar(viewYear, viewMonth, value, today, min, max);

    useEffect(() => {
        if (open && value) {
            setViewYear(Number(value.slice(0, 4)));
            setViewMonth(Number(value.slice(5, 7)) - 1);
        }

        if (open && trigger.current) {
            const rect = trigger.current.getBoundingClientRect();
            const popupHeight = 320;
            const spaceBelow = window.innerHeight - rect.bottom;
            const above = spaceBelow < popupHeight && rect.top > spaceBelow;
            setPos({
                top: above ? rect.top - popupHeight - 4 : rect.bottom + 4,
                left: Math.min(rect.left, window.innerWidth - 288),
                above,
            });
        }
    }, [open]);

    useEffect(() => {
        if (!open) return;

        const away = (event: PointerEvent) => {
            if (
                event.target instanceof Node &&
                !box.current?.contains(event.target) &&
                !popupRef.current?.contains(event.target)
            ) {
                setOpen(false);
            }
        };
        const escape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setOpen(false);
                trigger.current?.focus();
            }
        };
        document.addEventListener('pointerdown', away);
        document.addEventListener('keydown', escape);
        return () => {
            document.removeEventListener('pointerdown', away);
            document.removeEventListener('keydown', escape);
        };
    }, [open]);

    function prevMonth() {
        if (viewMonth === 0) {
            setViewYear(viewYear - 1);
            setViewMonth(11);
        } else {
            setViewMonth(viewMonth - 1);
        }
    }

    function nextMonth() {
        if (viewMonth === 11) {
            setViewYear(viewYear + 1);
            setViewMonth(0);
        } else {
            setViewMonth(viewMonth + 1);
        }
    }

    function pick(iso: string) {
        onChange(iso);
        setOpen(false);
        trigger.current?.focus();
    }

    const display = value
        ? size === 'compact'
            ? shortDate(value)
            : longDate(value)
        : (placeholder ?? t('Pick a date'));

    const triggerClass =
        size === 'compact'
            ? `h-7 rounded-sm border border-solid border-border bg-white px-1 text-[14px] leading-[18px] font-normal text-text tabular-nums outline-none focus:border-primary ${className}`
            : `h-10 w-full rounded-md border border-solid border-border bg-white px-3 text-[14px] leading-[18px] font-normal text-text outline-none focus:border-primary ${className}`;

    return (
        <div ref={box}>
            <button
                ref={trigger}
                type="button"
                disabled={disabled}
                aria-label={ariaLabel}
                aria-haspopup="dialog"
                aria-expanded={open}
                onClick={() => setOpen(!open)}
                className={`${triggerClass} text-left disabled:opacity-50`}
            >
                <span className={value ? '' : 'text-text-muted'}>
                    {display}
                </span>
            </button>
            {name && <input type="hidden" name={name} value={value} />}
            {open && (
                <div
                    ref={popupRef}
                    id={id}
                    role="dialog"
                    aria-modal="true"
                    aria-label={ariaLabel ?? t('Pick a date')}
                    style={{ top: pos.top, left: pos.left }}
                    className="fixed z-50 w-[280px] rounded-lg border border-solid border-border bg-white p-3 shadow-lg"
                >
                    <div className="mb-2 flex items-center justify-between">
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                aria-label={t('Previous year')}
                                onClick={() => setViewYear(viewYear - 1)}
                                className="flex h-7 w-7 items-center justify-center rounded-md text-[14px] text-text-muted hover:bg-surface"
                            >
                                «
                            </button>
                            <button
                                type="button"
                                aria-label={t('Previous month')}
                                onClick={prevMonth}
                                className="flex h-7 w-7 items-center justify-center rounded-md text-[14px] text-text-muted hover:bg-surface"
                            >
                                ‹
                            </button>
                        </div>
                        <span className="text-[14px] leading-[18px] font-semibold text-text">
                            {t(MONTHS[viewMonth])} {viewYear}
                        </span>
                        <div className="flex items-center gap-1">
                            <button
                                type="button"
                                aria-label={t('Next month')}
                                onClick={nextMonth}
                                className="flex h-7 w-7 items-center justify-center rounded-md text-[14px] text-text-muted hover:bg-surface"
                            >
                                ›
                            </button>
                            <button
                                type="button"
                                aria-label={t('Next year')}
                                onClick={() => setViewYear(viewYear + 1)}
                                className="flex h-7 w-7 items-center justify-center rounded-md text-[14px] text-text-muted hover:bg-surface"
                            >
                                »
                            </button>
                        </div>
                    </div>
                    <div className="grid grid-cols-7 gap-px">
                        {CALENDAR_DAYS.map((day) => (
                            <span
                                key={day}
                                className="flex h-7 items-center justify-center text-[11px] font-semibold text-text-muted"
                            >
                                {t(day)}
                            </span>
                        ))}
                        {days.map((day) => (
                            <button
                                key={day.iso}
                                type="button"
                                disabled={day.isDisabled || !day.inMonth}
                                tabIndex={-1}
                                onClick={() => {
                                    if (!day.isDisabled && day.inMonth)
                                        pick(day.iso);
                                }}
                                className={`flex h-7 items-center justify-center rounded-md text-[13px] ${
                                    day.isSelected
                                        ? 'bg-primary font-semibold text-white'
                                        : day.isToday && day.inMonth
                                          ? 'border border-solid border-primary text-text'
                                          : !day.inMonth
                                            ? 'text-transparent'
                                            : day.isDisabled
                                              ? 'text-text-disabled'
                                              : 'text-text hover:bg-surface'
                                }`}
                            >
                                {day.day}
                            </button>
                        ))}
                    </div>
                </div>
            )}
        </div>
    );
}
