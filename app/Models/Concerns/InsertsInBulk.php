<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Model;

/**
 * Writes many new records of a model with a few inserts, for work that
 * creates hundreds at once. No model events fire: whoever inserts sets
 * everything those events would have.
 */
trait InsertsInBulk
{
    /**
     * Rows per insert, well inside the database's limit on bound values.
     */
    protected const int ROWS_PER_INSERT = 500;

    /**
     * Give a new record its id and timestamps ahead of the insert, so
     * the records that belong to it can point at it.
     */
    public function prepareForInsert(): static
    {
        $this->setUniqueIds();
        $this->updateTimestamps();

        return $this;
    }

    /**
     * Insert prepared records, which must all have the same attributes set.
     *
     * @param  list<self>  $records
     */
    public static function insertPrepared(array $records): void
    {
        foreach (array_chunk($records, self::ROWS_PER_INSERT) as $chunk) {
            static::query()->toBase()->insert(array_map(fn (Model $record) => $record->getAttributes(), $chunk));

            foreach ($chunk as $record) {
                $record->exists = true;
                $record->wasRecentlyCreated = true;
                $record->syncOriginal();
            }
        }
    }
}
