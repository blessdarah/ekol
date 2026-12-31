import { Link, router, useForm, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';
import {
    destroyClass,
    updateClass,
} from '@/actions/App/Http/Controllers/SchoolClassController';
import { show as importStudents } from '@/actions/App/Http/Controllers/StudentImportController';
import { storeRoom } from '@/actions/App/Http/Controllers/StructureController';
import { t, tChoice } from '../../../lib/i18n';
import { ErrorText, Select, type SelectOption } from '../ui';
import {
    type ClassProp,
    type LevelsProps,
    NEW_ROOM,
    type RoomProp,
    smallInputClass,
    smallLabelClass,
} from './model';

/** The inline editor for one class: name, seats, who is in charge and home room. */
export function ClassEditor({
    item,
    classTeacher,
    staff,
    rooms,
    onClose,
}: {
    item: ClassProp;
    classTeacher: boolean;
    staff: LevelsProps['staff'];
    rooms: RoomProp[];
    onClose: () => void;
}) {
    const form = useForm({
        name: item.name,
        capacity: String(item.capacity),
        form_master_id: item.form_master_id ?? '',
        home_room_id: item.home_room_id ?? '',
    });
    const { data, setData, errors, processing } = form;
    const { can } = usePage<{ can: Record<string, boolean> }>().props;
    const [addingRoom, setAddingRoom] = useState(false);
    const [room, setRoom] = useState({
        code: '',
        capacity: String(item.capacity),
    });
    const [roomError, setRoomError] = useState<string | null>(null);
    const [removeError, setRemoveError] = useState<string | null>(null);
    const freeRooms = rooms.filter(
        (option) => option.home_of === null || option.home_of === item.id,
    );

    const lead = classTeacher ? t('Class teacher') : t('Form master');
    const noLead = classTeacher
        ? t('No class teacher yet')
        : t('No form master yet');
    const changed = data.form_master_id !== (item.form_master_id ?? '');
    const moving =
        classTeacher && changed
            ? item.own_subjects +
              (data.form_master_id ? item.unstaffed_subjects : 0)
            : 0;

    const staffOptions: SelectOption[] = [
        { value: '', label: noLead },
        ...staff.map((member) => ({
            value: member.id,
            label: member.name,
        })),
    ];

    const roomOptions: SelectOption[] = [
        { value: '', label: t('No home room yet') },
        ...freeRooms.map((option) => ({
            value: option.id,
            label: t(':code · :capacity seats', {
                code: option.code,
                capacity: option.capacity,
            }),
        })),
        { value: NEW_ROOM, label: t('+ Add a room…') },
    ];

    function submit(event: FormEvent) {
        event.preventDefault();
        form.transform((values) => ({
            ...values,
            form_master_id: values.form_master_id || null,
            home_room_id: values.home_room_id || null,
        }));
        form.patch(updateClass.url(item.id), {
            preserveScroll: true,
            onSuccess: onClose,
        });
    }

    function addRoom() {
        router.post(storeRoom.url(), room, {
            preserveScroll: true,
            preserveState: true,
            onSuccess: (page) => {
                const created = (page.props.rooms as RoomProp[]).find(
                    (option) => option.code === room.code.trim(),
                );

                if (created) {
                    setData('home_room_id', created.id);
                }
                setAddingRoom(false);
                setRoomError(null);
            },
            onError: (failed) => setRoomError(Object.values(failed)[0] ?? null),
        });
    }

    function remove() {
        router.delete(destroyClass.url(item.id), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: onClose,
            onError: (failed) =>
                setRemoveError(Object.values(failed)[0] ?? null),
        });
    }

    function handleRoomChange(value: string) {
        if (value === NEW_ROOM) {
            setAddingRoom(true);
        } else {
            setAddingRoom(false);
            setData('home_room_id', value);
        }
    }

    return (
        <form
            onSubmit={submit}
            className="flex flex-col gap-3 border-b border-solid border-border bg-primary-tint px-4 pt-3 pb-[14px] last:border-b-0"
        >
            <div className="flex items-center justify-between">
                <span className="text-[14px] leading-[18px] font-semibold text-primary">
                    {item.name}
                </span>
                <span className="flex items-center gap-3">
                    {can['manage-students'] && (
                        <Link
                            href={importStudents.url({
                                query: { class: item.id },
                            })}
                            className="text-[13px] leading-4 font-medium text-primary hover:underline"
                        >
                            {t('Import students')}
                        </Link>
                    )}
                    <span className="font-mono text-[13px] leading-4 text-text">
                        {item.students} / {item.capacity}
                    </span>
                </span>
            </div>
            <div className="flex gap-2">
                <label
                    className={`flex flex-1 flex-col gap-1 ${smallLabelClass}`}
                >
                    {t('Name')}
                    <input
                        type="text"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        className={smallInputClass}
                    />
                </label>
                <label
                    className={`flex w-[72px] shrink-0 flex-col gap-1 ${smallLabelClass}`}
                >
                    {t('Seats')}
                    <input
                        type="number"
                        min={1}
                        value={data.capacity}
                        onChange={(e) => setData('capacity', e.target.value)}
                        className={`${smallInputClass} tabular-nums`}
                    />
                </label>
            </div>
            <ErrorText message={errors.name ?? errors.capacity} />
            <div className="flex flex-col gap-2 sm:flex-row">
                <div
                    className={`flex flex-1 flex-col gap-1 ${smallLabelClass}`}
                >
                    {lead}
                    <Select
                        value={data.form_master_id}
                        onChange={(value) => setData('form_master_id', value)}
                        options={staffOptions}
                        placeholder={noLead}
                        label={lead}
                        size="compact"
                        className="w-full"
                    />
                    <ErrorText message={errors.form_master_id} />
                </div>
                <div
                    className={`flex flex-1 flex-col gap-1 ${smallLabelClass}`}
                >
                    {t('Home room')}
                    <Select
                        value={addingRoom ? NEW_ROOM : data.home_room_id}
                        onChange={handleRoomChange}
                        options={roomOptions}
                        placeholder={t('No home room yet')}
                        label={t('Home room')}
                        size="compact"
                        className="w-full"
                    />
                    <ErrorText message={errors.home_room_id} />
                </div>
            </div>
            {moving > 0 && (
                <p className="text-[13px] leading-[19px] text-text">
                    {data.form_master_id
                        ? tChoice(
                              '{1} This teacher will take :count subject of the class.|[2,*] This teacher will take :count subjects of the class.',
                              moving,
                          )
                        : tChoice(
                              '{1} :count subject of the class will have no teacher.|[2,*] :count subjects of the class will have no teacher.',
                              moving,
                          )}
                </p>
            )}
            {addingRoom && (
                <div className="flex flex-col gap-2 rounded-md border border-solid border-border bg-white p-2">
                    <div className="flex items-end gap-2">
                        <label
                            className={`flex flex-1 flex-col gap-1 ${smallLabelClass}`}
                        >
                            {t('Room name')}
                            <input
                                type="text"
                                placeholder="A5"
                                value={room.code}
                                onChange={(e) =>
                                    setRoom({ ...room, code: e.target.value })
                                }
                                className={smallInputClass}
                            />
                        </label>
                        <label
                            className={`flex w-[72px] shrink-0 flex-col gap-1 ${smallLabelClass}`}
                        >
                            {t('Seats')}
                            <input
                                type="number"
                                min={1}
                                value={room.capacity}
                                onChange={(e) =>
                                    setRoom({
                                        ...room,
                                        capacity: e.target.value,
                                    })
                                }
                                className={`${smallInputClass} tabular-nums`}
                            />
                        </label>
                        <button
                            type="button"
                            disabled={!room.code.trim()}
                            onClick={addRoom}
                            className="h-9 shrink-0 rounded-md border border-solid border-border px-3 text-[13px] font-medium text-primary hover:bg-surface disabled:opacity-50"
                        >
                            {t('Add')}
                        </button>
                    </div>
                    <ErrorText message={roomError} />
                </div>
            )}
            <div className="flex items-center gap-2">
                <button
                    type="submit"
                    disabled={processing}
                    className="flex h-8 items-center rounded-md bg-primary px-[14px] text-[13px] leading-4 font-semibold text-white hover:bg-primary-hover disabled:opacity-50"
                >
                    {t('Save class')}
                </button>
                <button
                    type="button"
                    onClick={onClose}
                    className="flex h-8 items-center px-[10px] text-[13px] leading-4 font-medium text-text hover:underline"
                >
                    {t('Cancel')}
                </button>
                <span className="flex-1" />
                <button
                    type="button"
                    onClick={remove}
                    className="text-[13px] leading-4 font-medium text-danger hover:underline"
                >
                    {t('Remove class')}
                </button>
            </div>
            <ErrorText message={removeError} />
        </form>
    );
}
