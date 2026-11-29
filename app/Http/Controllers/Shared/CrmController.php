<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\LeadActivity;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Visual sales pipeline shared by agents, partners and admins:
 * Kanban board, lead 360° page with activity log, drag-to-move stage changes.
 */
class CrmController extends Controller
{
    public function board(Request $request)
    {
        $user = $request->user();
        $leads = Lead::manageableBy($user)->with('assignee', 'property')
            ->when($request->q, fn ($q, $v) => $q->where(fn ($w) => $w->where('name', 'like', "%$v%")->orWhere('phone', 'like', "%$v%")))
            ->when($request->priority, fn ($q, $v) => $q->where('priority', $v))
            ->when($request->agent && ($user->isAdmin() || $user->isPartner()), fn ($q) => $q->where('assigned_to', $request->agent))
            // Keep the board focused: closed deals from the last 60 days only.
            ->where(fn ($q) => $q->whereNotIn('status', ['won', 'lost'])->orWhere('updated_at', '>=', now()->subDays(60)))
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")->orderBy('next_follow_up')
            ->get()->groupBy('status');

        $agents = match (true) {
            $user->isAdmin() => User::role('agent')->active()->orderBy('name')->get(['id', 'name']),
            $user->isPartner() => $user->subcontractors()->orderBy('name')->get(['id', 'name']),
            default => collect(),
        };

        $value = Lead::manageableBy($user)->whereIn('status', ['qualified', 'negotiation'])->sum('budget');

        return view('shared.crm-board', compact('leads', 'agents', 'value'));
    }

    public function show(Request $request, Lead $lead)
    {
        abort_unless($lead->canBeManagedBy($request->user()), 403);
        $lead->load(['activities.user', 'property', 'client', 'assignee', 'referrer', 'partner']);

        $related = $lead->client_id ? [
            'appointments' => $lead->client->clientAppointments()->with('property')->latest('scheduled_at')->take(5)->get(),
            'offers' => $lead->client->clientOffers()->with('property')->latest()->take(5)->get(),
        ] : null;

        return view('shared.crm-lead', compact('lead', 'related'));
    }

    public function storeActivity(Request $request, Lead $lead)
    {
        abort_unless($lead->canBeManagedBy($request->user()), 403);
        $data = $request->validate([
            'type' => ['required', Rule::in(LeadActivity::TYPES)],
            'body' => ['required', 'string', 'max:2000'],
            'next_follow_up' => ['nullable', 'date'],
        ]);

        $lead->activities()->create(['type' => $data['type'], 'body' => $data['body'], 'user_id' => $request->user()->id]);
        $lead->update(array_filter([
            'next_follow_up' => $data['next_follow_up'] ?? null,
            // Logging the first touch moves a fresh lead forward automatically.
            'status' => $lead->status === 'new' && $data['type'] !== 'note' ? 'contacted' : null,
        ]));

        return back()->with('success', label($data['type']).' logged.');
    }

    /** Stage change from the board (fetch, JSON) or the lead page (form). */
    public function move(Request $request, Lead $lead)
    {
        abort_unless($lead->canBeManagedBy($request->user()), 403);
        $data = $request->validate(['status' => ['required', Rule::in(Lead::STATUSES)]]);

        if ($lead->status !== $data['status']) {
            $from = $lead->status;
            $lead->update(['status' => $data['status']]);
            $lead->activities()->create([
                'type' => 'status_change', 'user_id' => $request->user()->id,
                'body' => 'Moved from '.label($from).' to '.label($data['status']).'.',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'status' => $lead->status]);
        }

        return back()->with('success', 'Lead moved to '.label($lead->status).'.');
    }
}
