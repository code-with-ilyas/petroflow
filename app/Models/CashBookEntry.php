<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashBookEntry extends Model
{
    protected $fillable = ['tenant_id', 'station_id', 'entry_date', 'party_name', 'entry_type', 'debit', 'credit', 'description', 'created_by'];

    protected function casts(): array
    {
        return ['entry_date' => 'date', 'debit' => 'decimal:2', 'credit' => 'decimal:2'];
    }
}
