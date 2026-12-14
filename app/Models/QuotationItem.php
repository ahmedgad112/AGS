<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One priced line. Lines change only while their quotation is a draft.
 *
 * @property int $id
 * @property string $description
 * @property numeric-string $quantity
 * @property numeric-string $unit_price
 * @property numeric-string $total
 */
class QuotationItem extends Model
{
    public $timestamps = false;

    protected $guarded = ['id'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['quantity' => 'decimal:2', 'unit_price' => 'decimal:2', 'total' => 'decimal:2'];
    }
}
