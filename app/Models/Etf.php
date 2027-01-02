<?php

namespace App\Models;

use Database\Factories\EtfFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'ticker', 'sec_series_id'])]
class Etf extends Model
{
    /** @use HasFactory<EtfFactory> */
    use HasFactory;

    public const SERIES_IDS = [
        'URTH' => 'S000035395',
        'IVV' => 'S000004310',
    ];

    public function equitySnapshots(): HasMany
    {
        return $this->hasMany(EquitySnapshot::class);
    }
}
