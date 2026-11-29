<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

/** Buyer profile: preferences help agents match the client to the right properties. */
class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $profile = $request->user()->clientProfile()->firstOrCreate([]);

        return view('client.profile', compact('profile'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:160'],
            'purpose' => ['required', 'in:buy,rent,invest'],
            'preferred_type' => ['nullable', 'in:'.implode(',', Property::TYPES)],
            'preferred_location' => ['nullable', 'string', 'max:80'],
            'budget_min' => ['nullable', 'numeric', 'min:0'],
            'budget_max' => ['nullable', 'numeric', 'gte:budget_min'],
            'financing' => ['required', 'in:cash,mortgage,undecided'],
            'preferred_contact' => ['required', 'in:phone,whatsapp,email'],
        ]);

        $request->user()->update(['phone' => $data['phone']]);
        $request->user()->clientProfile()->updateOrCreate([], collect($data)->except('phone')->all());

        return back()->with('success', 'Your buyer profile has been updated. We will use it to recommend properties.');
    }
}
