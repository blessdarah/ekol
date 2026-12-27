import { useForm, usePage } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';
import {
    store,
    update,
} from '@/actions/App/Http/Controllers/TimetableRoomController';
import { WEEKDAYS } from '../ui';
import { t } from '../../../lib/i18n';

export interface Block {
    weekday: number;
    period_id: string;
    reason: string | null;
}

export interface RoomRow {
    id: string;
    code: string;
    kind: string;
    capacity: number;
    home: string | null;
    booked: number;
    unavailable: Block[];
}

export interface RoomsProps {
    booking: 'draft' | 'live' | null;
    slotsAWeek: number;
    schoolDays: number;
    periods: { id: string; label: string }[];
    kinds: { value: string; label: string; special: boolean }[];
    rooms: RoomRow[];
}

export type RoomPanelProps = Omit<RoomsProps, 'rooms' | 'booking'> & {
    room: RoomRow | null;
    onAdded: (id: string | null) => void;
    onCancel: () => void;
};

/** The room a link asks for, as in /timetable/rooms?room=… */
function roomInUrl(url: string): string | null {
    return new URLSearchParams(url.split('?')[1] ?? '').get('room');
}

/** Above this share of the week there is little room to move lessons. */
export function isNearlyFull(booked: number, slotsAWeek: number): boolean {
    return slotsAWeek > 0 && booked / slotsAWeek >= 0.9;
}

export const GROUPS = [
    { key: 'all', label: 'All', test: () => true },
    {
        key: 'classroom',
        label: 'Classrooms',
        test: (kind: string) => kind === 'classroom',
    },
    {
        key: 'special',
        label: 'Laboratories',
        test: (kind: string) => kind === 'laboratory' || kind === 'computer',
    },
    {
        key: 'other',
        label: 'Halls and other',
        test: (kind: string) =>
            !['classroom', 'laboratory', 'computer'].includes(kind),
    },
];

/** Which rooms show, and which one is open in the panel. */
export function useRooms({ rooms, booking, ...shared }: RoomsProps) {
    const { url } = usePage();
    const [group, setGroup] = useState('all');
    const [selectedId, setSelectedId] = useState(() => roomInUrl(url));
    const [adding, setAdding] = useState(false);
    const panel = useRef<HTMLDivElement>(null);
    const [picks, setPicks] = useState(0);
    const test = GROUPS.find((option) => option.key === group)?.test;
    const shown = rooms.filter((room) => test?.(room.kind));
    const selected = adding
        ? null
        : (rooms.find((room) => room.id === selectedId) ?? shown[0] ?? null);

    // On narrow screens the panel sits below the list, out of sight.
    useEffect(() => {
        if (picks > 0 && !window.matchMedia('(min-width: 1024px)').matches) {
            panel.current?.scrollIntoView({
                behavior: 'smooth',
                block: 'start',
            });
        }
    }, [picks]);

    function choose(id: string | null) {
        setAdding(false);
        setSelectedId(id);
        setPicks((current) => current + 1);
    }

    function add() {
        setAdding(true);
        setPicks((current) => current + 1);
    }

    function filter(next: string) {
        const kept = GROUPS.find((option) => option.key === next)?.test;
        setGroup(next);

        if (selected && !kept?.(selected.kind)) {
            setSelectedId(null);
        }
    }

    return {
        rooms,
        booking,
        shared,
        group,
        filter,
        adding,
        add,
        cancelAdding: () => setAdding(false),
        choose,
        selected,
        shown,
        panel,
    };
}

export type RoomsModel = ReturnType<typeof useRooms>;

/** One room's edits as drafted so far, and saving them. */
export function useRoomPanel({
    room,
    slotsAWeek,
    schoolDays,
    periods,
    kinds,
    onAdded,
}: RoomPanelProps) {
    const form = useForm({
        code: room?.code ?? '',
        kind: room?.kind ?? 'classroom',
        capacity: String(room?.capacity ?? 45),
        unavailable: room?.unavailable ?? ([] as Block[]),
    });
    const { data, setData, processing, isDirty } = form;
    const errors = form.errors as Record<string, string | undefined>;
    const days = WEEKDAYS.map((name) => t(name))
        .map((label, index) => ({ label, index }))
        .filter(({ index }) => (schoolDays & (1 << index)) !== 0);
    const [draft, setDraft] = useState<{
        open: boolean;
        weekday: number;
        period_id: string;
        reason: string;
    }>({
        open: false,
        weekday: days[0]?.index ?? 0,
        period_id: periods[0]?.id ?? '',
        reason: '',
    });
    const kind = kinds.find((option) => option.value === room?.kind);

    function submit() {
        form.transform((values) => ({
            ...values,
            capacity: Number(values.capacity),
        }));

        if (room) {
            form.patch(update.url(room.id), { preserveScroll: true });
        } else {
            form.post(store.url(), {
                preserveScroll: true,
                onSuccess: (page) => onAdded(roomInUrl(page.url)),
            });
        }
    }

    function addBlock() {
        if (!draft.period_id) {
            return;
        }

        // Blocking a period again replaces its reason.
        setData('unavailable', [
            ...data.unavailable.filter(
                (block) =>
                    block.weekday !== draft.weekday ||
                    block.period_id !== draft.period_id,
            ),
            {
                weekday: draft.weekday,
                period_id: draft.period_id,
                reason: draft.reason.trim() || null,
            },
        ]);

        setDraft({ ...draft, open: false, reason: '' });
    }

    return {
        room,
        slotsAWeek,
        periods,
        kinds,
        data,
        setData,
        processing,
        isDirty,
        errors,
        days,
        draft,
        setDraft,
        kind,
        submit,
        addBlock,
    };
}

export type RoomPanelModel = ReturnType<typeof useRoomPanel>;
