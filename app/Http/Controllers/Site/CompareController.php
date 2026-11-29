<?php

namespace App\Http\Controllers\Site;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

/** Side-by-side comparison of up to 4 listings, kept in the visitor's session. */
class CompareController extends Controller
{
    public const MAX = 4;

    public static function ids(): array
    {
        return array_values(array_map('intval', session('compare', [])));
    }

    public function index()
    {
        $ids = self::ids();
        $properties = Property::published()->with('images', 'agent', 'partner')->whereIn('id', $ids)->get()
            ->sortBy(fn ($p) => array_search($p->id, $ids))->values();

        return view('site.compare', compact('properties'));
    }

    public function toggle(Request $request, Property $property)
    {
        abort_unless($property->status === 'approved', 404);
        $ids = self::ids();

        if (in_array($property->id, $ids, true)) {
            $ids = array_values(array_diff($ids, [$property->id]));
            $msg = 'Removed from comparison.';
        } elseif (count($ids) >= self::MAX) {
            return back()->with('warning', 'You can compare up to '.self::MAX.' properties. Remove one first.');
        } else {
            $ids[] = $property->id;
            $msg = 'Added to comparison ('.count($ids).'/'.self::MAX.').';
        }

        session(['compare' => $ids]);

        return $request->boolean('go') ? redirect()->route('compare.index') : back()->with('success', $msg);
    }

    public function clear()
    {
        session()->forget('compare');

        return redirect()->route('properties.index')->with('success', 'Comparison cleared.');
    }
}
