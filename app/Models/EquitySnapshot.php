<?php

namespace App\Models;

use Database\Factories\EquitySnapshotFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['etf_id', 'report_date', 'accession_number'])]
class EquitySnapshot extends Model
{
    /** @use HasFactory<EquitySnapshotFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['report_date' => 'immutable_date'];
    }

    public function etf(): BelongsTo
    {
        return $this->belongsTo(Etf::class);
    }

    public function etfHoldings(): HasMany
    {
        return $this->hasMany(EtfHolding::class);
    }
}
