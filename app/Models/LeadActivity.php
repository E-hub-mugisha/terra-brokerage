<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LeadActivity extends Model
{
    public const TYPES = ['note', 'call', 'email', 'meeting', 'whatsapp'];

    protected $guarded = ['id'];

    public function lead() { return $this->belongsTo(Lead::class); }
    public function user() { return $this->belongsTo(User::class); }

    public function getIconAttribute(): string
    {
        return match ($this->type) {
            'call' => 'telephone',
            'email' => 'envelope',
            'meeting' => 'people',
            'whatsapp' => 'whatsapp',
            'status_change' => 'arrow-right-circle',
            default => 'sticky',
        };
    }
}
