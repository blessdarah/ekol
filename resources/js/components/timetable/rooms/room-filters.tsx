import { Select } from '../../structure/ui';
import { t } from '../../../lib/i18n';
import { GROUPS, type RoomsModel } from './model';

/** The room kinds to filter the list by, with how many of each. */
export function RoomFilters({ rooms: model }: { rooms: RoomsModel }) {
    const { rooms, group, filter } = model;

    return (
        <Select
            label={t('Type')}
            value={group}
            onChange={filter}
            options={GROUPS.map((option) => ({
                value: option.key,
                label: `${t(option.label)} · ${
                    rooms.filter((room) => option.test(room.kind)).length
                }`,
            }))}
            size="compact"
            searchable={false}
            className="h-9 w-full"
        />
    );
}
