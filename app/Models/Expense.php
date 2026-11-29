<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $guarded = ['id'];

    public const CATEGORIES = ['marketing', 'salaries', 'rent', 'utilities', 'transport', 'software', 'other'];

    protected $casts = ['spent_on' => 'date', 'amount' => 'decimal:2'];

    public function recorder() { return $this->belongsTo(User::class, 'recorded_by'); }
}
