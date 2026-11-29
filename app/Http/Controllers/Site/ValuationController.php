<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Property;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** "What's my property worth?" — seller lead generation feeding the CRM. */
class ValuationController extends Controller
{
    public function create()
    {
        // Indicative market medians from live listings, shown as context on the page.
        $medians = Property::published()->where('purpose', 'sale')
            ->selectRaw('type, COUNT(*) n, AVG(price) avg_price')->groupBy('type')->get()->keyBy('type');

        return view('site.valuation', compact('medians'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'type' => ['required', Rule::in(Property::TYPES)],
            'purpose' => ['required', 'in:sell,rent_out'],
            'district' => ['required', Rule::in(Property::DISTRICTS)],
            'sector' => ['nullable', 'string', 'max:80'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'size_sqm' => ['nullable', 'integer', 'min:0'],
            'expected_price' => ['nullable', 'numeric', 'min:0'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $summary = collect([
            label($data['type']).' in '.collect([$data['sector'] ?? null, $data['district']])->filter()->implode(', '),
            ! empty($data['bedrooms']) ? $data['bedrooms'].' bedrooms' : null,
            ! empty($data['size_sqm']) ? number_format($data['size_sqm']).' m²' : null,
            ! empty($data['expected_price']) ? 'Owner expects '.money($data['expected_price']) : null,
            'Wants to '.($data['purpose'] === 'sell' ? 'sell' : 'rent it out'),
        ])->filter()->implode(' · ');

        Inquiry::create([
            'user_id' => $request->user()?->id,
            'type' => 'service',
            'name' => $data['name'], 'email' => $data['email'] ?? '', 'phone' => $data['phone'],
            'subject' => 'Valuation request',
            'message' => $summary.(! empty($data['message']) ? "\n\n".$data['message'] : ''),
        ]);

        $lead = Lead::create([
            'name' => $data['name'], 'email' => $data['email'] ?? null, 'phone' => $data['phone'],
            'source' => 'website', 'interest' => 'sell', 'priority' => 'high',
            'property_type' => $data['type'], 'preferred_location' => $data['district'],
            'budget' => $data['expected_price'] ?? null,
            'client_id' => $request->user()?->isClient() ? $request->user()->id : null,
            'next_follow_up' => now()->addDay()->toDateString(),
            'notes' => 'Valuation request: '.$summary.(! empty($data['message']) ? "\n".$data['message'] : ''),
        ]);

        alert_users(admins(), 'New valuation request', $data['name'].' · '.$summary, route('crm.leads.show', $lead), 'clipboard-data', 'orange');

        return redirect()->route('valuation.create')->with('success', 'Thank you! A Terra valuation specialist will call you within one business day.');
    }
}
