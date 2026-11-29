<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ClientProfile extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['budget_min' => 'decimal:2', 'budget_max' => 'decimal:2'];

    public function user() { return $this->belongsTo(User::class); }
}
