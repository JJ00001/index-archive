<?php

namespace App\Models;

use Database\Factories\SecurityFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['isin', 'display_name'])]
class Security extends Model
{
    /** @use HasFactory<SecurityFactory> */
    use HasFactory;

    public function etfHoldings(): HasMany
    {
        return $this->hasMany(EtfHolding::class);
    }
}
