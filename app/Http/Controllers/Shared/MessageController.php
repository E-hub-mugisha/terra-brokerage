<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Agent\ClientController;
use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Property;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Private client ↔ agent/partner messaging, optionally about a listing. */
class MessageController extends Controller
{
    public function index(Request $request, ?Conversation $conversation = null)
    {
        $user = $request->user();
        $conversations = Conversation::for($user)->with(['client', 'agent', 'property', 'latestMessage'])
            ->withCount(['messages as unread' => fn ($q) => $q->whereNull('read_at')->where('user_id', '!=', $user->id)])
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w
                ->whereHas('client', fn ($c) => $c->where('name', 'like', "%$v%"))
                ->orWhereHas('agent', fn ($a) => $a->where('name', 'like', "%$v%"))
                ->orWhereHas('property', fn ($p) => $p->where('title', 'like', "%$v%"))))
            ->orderByDesc('last_message_at')->get();

        if ($conversation) {
            abort_unless($conversation->hasParticipant($user), 403);
            $conversation->messages()->whereNull('read_at')->where('user_id', '!=', $user->id)->update(['read_at' => now()]);
            $conversation->load(['messages.user', 'property', 'client', 'agent']);
        }

        return view('shared.messages', ['conversations' => $conversations, 'active' => $conversation]);
    }

    public function send(Request $request, Conversation $conversation)
    {
        $user = $request->user();
        abort_unless($conversation->hasParticipant($user), 403);
        $data = $request->validate(['body' => ['required', 'string', 'max:3000']]);

        $this->post($conversation, $user, $data['body']);

        return redirect()->route('messages.show', $conversation)->withFragment('latest');
    }

    /**
     * Start (or reopen) a conversation.
     *  - Client: about a listing → with its agent/partner.
     *  - Agent/partner: with one of their clients.
     */
    public function start(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'property_id' => ['nullable', 'exists:properties,id'],
            'client_id' => ['nullable', 'exists:users,id'],
            'body' => ['nullable', 'string', 'max:3000'],
        ]);

        if ($user->isClient()) {
            $property = Property::findOrFail($data['property_id'] ?? 0);
            abort_unless($property->status === 'approved'
                || $property->transactions()->where('client_id', $user->id)->exists(), 404);
            $agentId = $property->agent_id ?? $property->partner_id;
            abort_unless($agentId, 422, 'This listing has no assigned agent yet.');
            $keys = ['property_id' => $property->id, 'client_id' => $user->id, 'agent_id' => $agentId];
        } elseif ($user->isAgent() || $user->isPartner()) {
            $client = User::role('client')->findOrFail($data['client_id'] ?? 0);
            $related = ClientController::clientQuery($user)->whereKey($client->id)->exists()
                || ($user->isPartner() && Lead::where('partner_id', $user->id)->where('client_id', $client->id)->exists());
            abort_unless($related, 403);
            $keys = ['property_id' => $data['property_id'] ?? null, 'client_id' => $client->id, 'agent_id' => $user->id];
        } else {
            abort(403);
        }

        $conversation = Conversation::firstOrCreate($keys, ['last_message_at' => now()]);
        if (! empty($data['body'])) {
            $this->post($conversation, $user, $data['body']);
        }

        return redirect()->route('messages.show', $conversation);
    }

    private function post(Conversation $conversation, User $user, string $body): void
    {
        $conversation->messages()->create(['user_id' => $user->id, 'body' => $body]);
        $conversation->update(['last_message_at' => now()]);

        alert_users($conversation->otherParty($user), 'New message from '.$user->name,
            Str::limit($body, 90), route('messages.show', $conversation), 'chat-left-text', 'info');
    }
}
