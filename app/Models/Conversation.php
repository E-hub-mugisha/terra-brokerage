<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A private thread between a client and the agent/partner handling a listing. */
class Conversation extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['last_message_at' => 'datetime'];

    public function property() { return $this->belongsTo(Property::class); }
    public function client() { return $this->belongsTo(User::class, 'client_id'); }
    public function agent() { return $this->belongsTo(User::class, 'agent_id'); }
    public function messages() { return $this->hasMany(Message::class)->oldest(); }
    public function latestMessage() { return $this->hasOne(Message::class)->latestOfMany(); }

    public function scopeFor($q, User $user)
    {
        return $q->where(fn ($w) => $w->where('client_id', $user->id)->orWhere('agent_id', $user->id));
    }

    public function hasParticipant(User $user): bool
    {
        return in_array($user->id, [$this->client_id, $this->agent_id], true);
    }

    public function otherParty(User $user): ?User
    {
        return $user->id === $this->client_id ? $this->agent : $this->client;
    }

    public function unreadFor(User $user): int
    {
        return $this->messages()->whereNull('read_at')->where('user_id', '!=', $user->id)->count();
    }
}
