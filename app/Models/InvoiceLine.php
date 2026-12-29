<?php

namespace App\Models;

use App\Models\Concerns\InsertsInBulk;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One item on a student's bill, copied from the fee structure the day
 * the invoice was issued. Later changes to the structure never reach it,
 * except where the fee is paid, while no money has gone to it yet.
 *
 * @property string $id
 * @property string $invoice_id
 * @property string|null $fee_item_id
 * @property string $name
 * @property int $position
 * @property bool $is_spread
 * @property string $amount
 * @property bool $paid_to_ministry
 */
class InvoiceLine extends Model
{
    use HasUuids, InsertsInBulk;

    protected $fillable = [
        'invoice_id',
        'fee_item_id',
        'name',
        'position',
        'is_spread',
        'amount',
        'paid_to_ministry',
    ];

    protected static function booted(): void
    {
        static::saved(function (InvoiceLine $record): void {
            Invoice::syncStatuses([$record->invoice_id, (string) $record->getRawOriginal('invoice_id')]);
        });
        static::deleted(function (InvoiceLine $record): void {
            Invoice::syncStatuses([$record->invoice_id]);
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_spread' => 'boolean',
            'paid_to_ministry' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Invoice, $this>
     */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /**
     * @return BelongsTo<FeeItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class, 'fee_item_id');
    }
}
