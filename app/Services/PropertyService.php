<?php

namespace App\Services;

use App\Models\Property;
use App\Models\PropertyOwner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class PropertyService
{
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'min:20'],
            'type' => ['required', Rule::in(Property::TYPES)],
            'purpose' => ['required', Rule::in(Property::PURPOSES)],
            'price' => ['required', 'numeric', 'min:1'],
            'district' => ['required', 'string', 'max:80'],
            'sector' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:160'],
            'latitude' => ['nullable', 'numeric', 'between:-3,-1', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:28.8,31', 'required_with:latitude'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'area_sqm' => ['nullable', 'integer', 'min:0'],
            'plot_sqm' => ['nullable', 'integer', 'min:0'],
            'year_built' => ['nullable', 'integer', 'min:1900', 'max:'.(date('Y') + 3)],
            'features' => ['nullable', 'array'],
            'features.*' => ['string'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:4096'],
            // owner (CRM)
            'owner_id' => ['nullable', 'exists:property_owners,id'],
            'owner.full_name' => ['required_without:owner_id', 'nullable', 'string', 'max:120'],
            'owner.phone' => ['required_without:owner_id', 'nullable', 'string', 'max:30'],
            'owner.alt_phone' => ['nullable', 'string', 'max:30'],
            'owner.email' => ['nullable', 'email'],
            'owner.national_id' => ['nullable', 'string', 'max:30'],
            'owner.address' => ['nullable', 'string', 'max:160'],
            'owner.preferred_contact' => ['nullable', Rule::in(['phone', 'whatsapp', 'email', 'visit'])],
            'owner.best_time_to_call' => ['nullable', 'string', 'max:60'],
            'owner.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * Status attributes for a listing saved by an agent or operator:
     * draft, kept sold/rented, live immediately for auto-publishing operators, otherwise pending review.
     */
    public function statusFor(Request $request, Property $property): array
    {
        if ($request->boolean('draft')) {
            return ['status' => 'draft'];
        }
        if (in_array($property->status, ['sold', 'rented'], true)) {
            return ['status' => $property->status];
        }
        $user = $request->user();
        if ($user->canAutoPublish()) {
            return ['status' => 'approved', 'approved_by' => $user->id, 'approved_at' => $property->approved_at ?? now(), 'rejection_reason' => null];
        }

        return ['status' => 'pending'];
    }

    /** Validate + persist a property with its owner and images. */
    public function save(Request $request, Property $property, array $extra = []): Property
    {
        $data = $request->validate($this->rules());

        return DB::transaction(function () use ($request, $property, $data, $extra) {
            $ownerId = $data['owner_id'] ?? null;
            $ownerData = array_filter($data['owner'] ?? [], fn ($v) => $v !== null && $v !== '');
            if ($ownerId) {
                // Existing owner picked: the form was filled with their details, so save any edits to them.
                if ($ownerData) {
                    PropertyOwner::whereKey($ownerId)->first()?->fill($ownerData)->save();
                }
            } elseif (! empty($ownerData['phone'])) {
                $owner = PropertyOwner::firstOrNew(['phone' => $ownerData['phone']]);
                $owner->fill($ownerData);
                $owner->created_by ??= $request->user()->id;
                $owner->save();
                $ownerId = $owner->id;
            }

            $attrs = collect($data)->except(['owner', 'owner_id', 'images'])->all();
            $attrs['features'] = $data['features'] ?? [];
            $attrs['owner_id'] = $ownerId;

            $property->fill($attrs + $extra);
            $property->submitted_by ??= $request->user()->id;
            $isNew = ! $property->exists;
            $property->save();

            if ($property->status === 'pending' && ! $request->user()->isAdmin()) {
                alert_users(admins(), $isNew ? 'New listing awaiting approval' : 'Edited listing awaiting approval',
                    '“'.$property->title.'” by '.$request->user()->name.'.', route('admin.properties.show', $property), 'house-add', 'orange');
            }

            foreach ($request->file('images', []) as $i => $file) {
                $path = upload_file($file, 'properties');
                $property->images()->create(['path' => $path, 'sort' => $property->images()->count() + $i]);
                if (! $property->cover_image) {
                    $property->update(['cover_image' => $path]);
                }
            }

            return $property;
        });
    }

    public function delete(Property $property): void
    {
        foreach ($property->images as $img) {
            if (! str_starts_with($img->path, 'http')) {
                Storage::disk('uploads')->delete($img->path);
            }
        }
        $property->delete();
    }
}
