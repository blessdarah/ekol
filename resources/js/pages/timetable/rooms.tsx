import { ManagementTabs } from '../../components/structure/ui';
import PageHeader from '../../components/shell/page-header';
import { Head, Link } from '@inertiajs/react';
import { setup } from '@/actions/App/Http/Controllers/TimetableController';
import { index } from '@/actions/App/Http/Controllers/TimetableRoomController';
import { quietActionClass } from '../../components/timetable/ui';
import { withAppShell } from '../../layouts/app-layout';
import { t, tChoice } from '../../lib/i18n';
import {
    type RoomsProps,
    useRooms,
} from '../../components/timetable/rooms/model';
import { RoomPanel } from '../../components/timetable/rooms/room-panel';
import { RoomTable } from '../../components/timetable/rooms/room-table';

function Rooms(props: RoomsProps) {
    const model = useRooms(props);
    const { rooms, shared, adding, selected, panel, choose, cancelAdding } =
        model;

    return (
        <div className="flex flex-col gap-5 lg:min-h-[calc(100vh-56px)]">
            <Head title={t('Rooms')} />
            <PageHeader
                root={{ label: t('Rooms'), href: index.url() }}
                title={t('Rooms')}
                meta={tChoice(
                    '{1} :count room. The timetable books lessons from this list.|[2,*] :count rooms. The timetable books lessons from this list.',
                    rooms.length,
                )}
                action={
                    <Link href={setup.url()} className={quietActionClass}>
                        {t('Timetable')}
                    </Link>
                }
            />
            <ManagementTabs group="structure" active="rooms" />

            <div className="flex flex-1 flex-col gap-8 lg:flex-row">
                <RoomTable rooms={model} />

                {selected || adding ? (
                    <div
                        ref={panel}
                        className="min-w-0 flex-1 scroll-mt-20 lg:scroll-mt-0"
                    >
                        <RoomPanel
                            key={selected?.id ?? 'new'}
                            room={selected}
                            onAdded={choose}
                            onCancel={cancelAdding}
                            {...shared}
                        />
                    </div>
                ) : null}
            </div>
        </div>
    );
}

export default withAppShell(Rooms);
