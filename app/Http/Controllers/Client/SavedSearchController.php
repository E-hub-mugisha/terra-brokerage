<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\SavedSearch;
use Illuminate\Http\Request;

class SavedSearchController extends Controller
{
    public const KEYS = ['q', 'type', 'purpose', 'district', 'min_price', 'max_price', 'bedrooms'];

    public function index(Request $request)
    {
        $searches = $request->user()->savedSearches()->latest()->get();

        return view('client.searches', compact('searches'));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['nullable', 'string', 'max:80']]);
        $filters = array_filter($request->only(self::KEYS), fn ($v) => $v !== null && $v !== '');

        if ($request->user()->savedSearches()->count() >= 10) {
            return back()->with('warning', 'You can keep up to 10 saved searches. Delete one first.');
        }

        $search = new SavedSearch(['filters' => $filters, 'last_checked_at' => now()]);
        $search->name = $data['name'] ?: $search->summary;
        $request->user()->savedSearches()->save($search);

        return back()->with('success', 'Search saved. We\'ll highlight new matching listings on your dashboard.');
    }

    /** Open the search on the listings page and reset its "new" counter. */
    public function open(Request $request, SavedSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 403);
        $search->update(['last_checked_at' => now()]);

        return redirect()->route('properties.index', $search->filters ?? []);
    }

    public function destroy(Request $request, SavedSearch $search)
    {
        abort_unless($search->user_id === $request->user()->id, 403);
        $search->delete();

        return back()->with('success', 'Saved search deleted.');
    }
}
