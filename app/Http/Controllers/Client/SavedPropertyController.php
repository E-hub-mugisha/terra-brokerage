<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class SavedPropertyController extends Controller
{
    public function index(Request $request)
    {
        $properties = $request->user()->savedProperties()->with('images')->latest('saved_properties.created_at')->paginate(12);

        return view('client.saved', compact('properties'));
    }

    public function toggle(Request $request, Property $property)
    {
        $result = $request->user()->savedProperties()->toggle($property->id);

        return back()->with('success', count($result['attached']) ? 'Property saved to your list.' : 'Property removed from your saved list.');
    }
}
