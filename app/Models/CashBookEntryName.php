<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Cash Book dropdown ke naam — ek dafa add, har dafa list mein. */
class CashBookEntryName extends Model
{
    protected $fillable = ['tenant_id', 'station_id', 'name', 'entry_type', 'description', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
