<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\PropertyImage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Remove a listing photo (admins: any listing; agents/partners: their own listings). */
class PropertyImageController extends Controller
{
    public function destroy(Request $request, Property $property, PropertyImage $image)
    {
        abort_unless($image->property_id === $property->id, 404);
        $user = $request->user();
        abort_unless($user->isAdmin() || $property->agent_id === $user->id || $property->partner_id === $user->id, 403);

        if (! str_starts_with($image->path, 'http')) {
            Storage::disk('uploads')->delete($image->path);
        }
        $image->delete();

        // If the cover was removed, promote the next photo (or clear it).
        if ($property->cover_image === $image->path) {
            $property->update(['cover_image' => $property->images()->orderBy('sort')->value('path')]);
        }

        return back()->with('success', 'Photo deleted.');
    }
}
