<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user()->load('clientProfile');
        $profile = $user->clientProfile;

        // Recommendations based on the client's stated preferences
        $recommended = Property::published()->with('images')
            ->when($profile?->purpose === 'rent', fn ($q) => $q->where('purpose', 'rent'))
            ->when(in_array($profile?->purpose, ['buy', 'invest']), fn ($q) => $q->where('purpose', 'sale'))
            ->when($profile?->preferred_type, fn ($q, $v) => $q->where('type', $v))
            ->when($profile?->preferred_location, fn ($q, $v) => $q->where('district', $v))
            ->when($profile?->budget_max, fn ($q, $v) => $q->where('price', '<=', $v))
            ->latest()->take(3)->get();
        if ($recommended->isEmpty()) {
            $recommended = Property::published()->with('images')->where('is_featured', true)->take(3)->get();
        }

        return view('client.dashboard', [
            'user' => $user,
            'profileComplete' => $profile && $profile->preferred_type && $profile->budget_max,
            'stats' => [
                'saved' => $user->savedProperties()->count(),
                'inquiries' => $user->inquiries()->count(),
                'appointments' => $user->clientAppointments()->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now())->count(),
                'offers' => $user->clientOffers()->whereIn('status', ['pending', 'countered'])->count(),
            ],
            'upcoming' => $user->clientAppointments()->with('property', 'agent')->whereIn('status', ['pending', 'confirmed'])->where('scheduled_at', '>=', now())->orderBy('scheduled_at')->take(4)->get(),
            'offers' => $user->clientOffers()->with('property')->latest()->take(4)->get(),
            'transactions' => $user->clientTransactions()->with('property')->latest()->take(3)->get(),
            'recommended' => $recommended,
            'searches' => $user->savedSearches()->latest()->take(3)->get()->each(fn ($s) => $s->setAttribute('new_count', $s->newMatchesCount())),
            'unreadMessages' => $user->unreadMessagesCount(),
        ]);
    }
}
