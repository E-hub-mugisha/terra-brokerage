<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $featured = Property::published()->with('images')->where('is_featured', true)->latest()->take(6)->get();
        if ($featured->count() < 3) {
            $featured = Property::published()->with('images')->latest()->take(6)->get();
        }

        return view('site.home', [
            'featured' => $featured,
            'latestRent' => Property::published()->with('images')->where('purpose', 'rent')->latest()->take(3)->get(),
            'agents' => User::role('agent')->active()->whereNull('partner_id')->withCount(['agentTransactions as deals' => fn ($q) => $q->where('status', 'completed')])->orderByDesc('deals')->take(4)->get(),
            'typeCounts' => Property::published()->selectRaw('type, count(*) as total')->groupBy('type')->pluck('total', 'type'),
            'stats' => [
                'listings' => Property::published()->count(),
                'closed' => Transaction::where('status', 'completed')->count(),
                'agents' => User::role('agent')->active()->count(),
                'partners' => User::role('partner')->active()->count(),
            ],
        ]);
    }

    public function services()
    {
        return view('site.services');
    }

    public function partnersProgram()
    {
        return view('site.partners', ['plans' => SubscriptionPlan::where('is_active', true)->orderBy('price')->get()]);
    }

    public function contact()
    {
        return view('site.contact');
    }

    public function sendContact(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'type' => ['required', 'in:general,service'],
            'subject' => ['required', 'string', 'max:160'],
            'message' => ['required', 'string', 'max:3000'],
        ]);

        Inquiry::create($data + ['user_id' => $request->user()?->id]);

        if ($data['type'] === 'service' && $data['phone']) {
            Lead::create([
                'name' => $data['name'], 'email' => $data['email'], 'phone' => $data['phone'],
                'source' => 'website', 'interest' => str_contains(strtolower($data['subject']), 'sell') ? 'sell' : 'buy',
                'notes' => $data['subject']."\n".$data['message'], 'client_id' => $request->user()?->id,
            ]);
        }

        return back()->with('success', 'Thank you! Our team will get back to you within 24 hours.');
    }
}
