<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Agent\ClientController;
use App\Http\Controllers\Controller;
use App\Models\Lead;
use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

/** ⌘K command palette: role-scoped search across the records each user can open. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json(['groups' => []]);
        }

        $user = $request->user();
        $like = "%$q%";
        $groups = [];

        // Listings
        $props = Property::query()
            ->when($user->isAdmin(), fn ($w) => $w)
            ->when($user->isAgent(), fn ($w) => $w->where('agent_id', $user->id))
            ->when($user->isPartner(), fn ($w) => $w->where('partner_id', $user->id))
            ->when($user->isClient(), fn ($w) => $w->published())
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('reference', 'like', $like)->orWhere('district', 'like', $like)->orWhere('sector', 'like', $like))
            ->take(6)->get();
        $groups['Properties'] = $props->map(fn ($p) => [
            'title' => $p->title, 'meta' => $p->reference.' · '.$p->price_label.' · '.label($p->status), 'icon' => 'buildings',
            'url' => $user->isAdmin() ? route('admin.properties.show', $p) : route('properties.show', $p),
        ]);

        // Leads (staff)
        if (! $user->isClient()) {
            $groups['Leads'] = Lead::manageableBy($user)
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like))
                ->take(6)->get()->map(fn ($l) => [
                    'title' => $l->name, 'meta' => $l->phone.' · '.label($l->status), 'icon' => 'funnel', 'url' => route('crm.leads.show', $l),
                ]);
        }

        // Transactions
        $tx = Transaction::with('property')
            ->when(! $user->isAdmin(), fn ($w) => $w->where(fn ($x) => $x->where('client_id', $user->id)->orWhere('agent_id', $user->id)->orWhere('partner_id', $user->id)))
            ->where(fn ($w) => $w->where('reference', 'like', $like)->orWhereHas('property', fn ($p) => $p->where('title', 'like', $like)))
            ->take(5)->get();
        $groups['Transactions'] = $tx->map(fn ($t) => [
            'title' => $t->reference, 'meta' => $t->property->title.' · '.label($t->status), 'icon' => 'arrow-left-right',
            'url' => TransactionDocumentController::dealUrl($t, $user),
        ]);

        // People
        if ($user->isAdmin()) {
            $groups['Users'] = User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                ->take(6)->get()->map(fn ($u) => [
                    'title' => $u->name, 'meta' => label($u->role).' · '.$u->email, 'icon' => 'person', 'url' => route('admin.users.edit', $u),
                ]);
            $groups['Owners'] = PropertyOwner::where(fn ($w) => $w->where('full_name', 'like', $like)->orWhere('phone', 'like', $like))
                ->take(4)->get()->map(fn ($o) => [
                    'title' => $o->full_name, 'meta' => 'Owner · '.$o->phone, 'icon' => 'person-vcard', 'url' => route('admin.owners.show', $o),
                ]);
        } elseif ($user->isAgent()) {
            $groups['Clients'] = ClientController::clientQuery($user)
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like)->orWhere('phone', 'like', $like))
                ->take(5)->get()->map(fn ($c) => [
                    'title' => $c->name, 'meta' => 'Client · '.$c->phone, 'icon' => 'person-heart', 'url' => route('agent.clients.show', $c),
                ]);
        }

        return response()->json([
            'groups' => collect($groups)->filter(fn ($items) => $items->isNotEmpty())
                ->map(fn ($items, $label) => ['label' => $label, 'items' => $items->values()])->values(),
        ]);
    }
}
