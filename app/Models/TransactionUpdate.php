<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionUpdate extends Model
{
    protected $guarded = ['id'];

    public function transaction() { return $this->belongsTo(Transaction::class); }
    public function user() { return $this->belongsTo(User::class); }
}
