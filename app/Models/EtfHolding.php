<?php

namespace App\Models;

use Database\Factories\EtfHoldingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['equity_snapshot_id', 'security_id', 'reported_weight'])]
class EtfHolding extends Model
{
    /** @use HasFactory<EtfHoldingFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['reported_weight' => 'decimal:14'];
    }

    public function equitySnapshot(): BelongsTo
    {
        return $this->belongsTo(EquitySnapshot::class);
    }

    public function security(): BelongsTo
    {
        return $this->belongsTo(Security::class);
    }
}
