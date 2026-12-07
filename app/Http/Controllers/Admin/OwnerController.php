<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyOwner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** CRM: every property owner with full contact details and all their listings. */
class OwnerController extends Controller
{
    public function index(Request $request)
    {
        $owners = PropertyOwner::search($request->q)
            ->withCount('properties')
            ->withCount(['properties as live_count' => fn ($q) => $q->where('status', 'approved')])
            ->withSum('properties as portfolio', 'price')
            ->with(['properties' => fn ($q) => $q->select('id', 'owner_id', 'title', 'reference', 'status')->latest()])
            ->when($request->stale, fn ($q) => $q->where(fn ($w) => $w->whereNull('last_contacted_at')->orWhere('last_contacted_at', '<', now()->subDays(30))))
            ->orderBy($request->sort === 'recent' ? 'created_at' : 'full_name', $request->sort === 'recent' ? 'desc' : 'asc')
            ->paginate(20)->withQueryString();

        return view('admin.owners.index', compact('owners'));
    }

    public function show(PropertyOwner $owner)
    {
        $owner->load(['properties.images', 'properties.agent', 'properties.partner', 'properties.transactions.client', 'creator']);

        return view('admin.owners.show', compact('owner'));
    }

    public function create()
    {
        return view('admin.owners.form', ['owner' => new PropertyOwner(['preferred_contact' => 'phone'])]);
    }

    public function store(Request $request)
    {
        $owner = PropertyOwner::create($this->validated($request) + ['created_by' => auth()->id()]);

        return redirect()->route('admin.owners.show', $owner)->with('success', 'Owner added to CRM.');
    }

    public function edit(PropertyOwner $owner)
    {
        return view('admin.owners.form', compact('owner'));
    }

    public function update(Request $request, PropertyOwner $owner)
    {
        $owner->update($this->validated($request, $owner));

        return redirect()->route('admin.owners.show', $owner)->with('success', 'Owner details updated.');
    }

    public function destroy(PropertyOwner $owner)
    {
        if ($owner->properties()->exists()) {
            return back()->with('error', $owner->full_name.' still has listings. Delete the listings or assign them to another owner first.');
        }
        $this->deletePhoto($owner->photo);
        $owner->delete();

        return redirect()->route('admin.owners.index')->with('success', 'Owner removed.');
    }

    public function contacted(Request $request, PropertyOwner $owner)
    {
        $note = trim((string) $request->input('note'));
        $owner->update([
            'last_contacted_at' => now(),
            'notes' => $note ? trim(now()->format('d M Y').' — '.$note."\n".$owner->notes) : $owner->notes,
        ]);

        return back()->with('success', 'Contact logged for '.$owner->full_name.'.');
    }

    private function validated(Request $request, ?PropertyOwner $owner = null): array
    {
        $data = $request->validate([
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'remove_photo' => ['nullable', 'boolean'],
            'full_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:30'],
            'alt_phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'national_id' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:160'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'preferred_contact' => ['required', 'in:phone,whatsapp,email,visit'],
            'best_time_to_call' => ['nullable', 'string', 'max:60'],
            'bank_name' => ['nullable', 'string', 'max:80'],
            'bank_account' => ['nullable', 'string', 'max:60'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        unset($data['photo'], $data['remove_photo']);

        // New upload replaces the old photo; "remove photo" clears it.
        if ($request->hasFile('photo')) {
            $this->deletePhoto($owner?->photo);
            $data['photo'] = $request->file('photo')->store('owners', 'uploads');
        } elseif ($request->boolean('remove_photo') && $owner?->photo) {
            $this->deletePhoto($owner->photo);
            $data['photo'] = null;
        }

        return $data;
    }

    private function deletePhoto(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            Storage::disk('uploads')->delete($path);
        }
    }
}
