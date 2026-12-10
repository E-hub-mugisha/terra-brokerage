<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PhotoAndOwnerDeletionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_photos_can_be_deleted_by_admin_and_listing_owner_only(): void
    {
        Storage::fake('uploads');
        $agent = $this->user('agent@terra.rw');
        $property = $agent->agentProperties()->firstOrFail();
        $property->images()->delete(); // start from a listing with only the two test photos
        $path = UploadedFile::fake()->image('a.jpg')->store('properties', 'uploads');
        $second = UploadedFile::fake()->image('b.jpg')->store('properties', 'uploads');
        $cover = $property->images()->create(['path' => $path, 'sort' => 0]);
        $other = $property->images()->create(['path' => $second, 'sort' => 1]);
        $property->update(['cover_image' => $path]);

        // The edit form and admin page show delete buttons.
        $this->actingAs($agent)->get("/agent/properties/{$property->id}/edit")->assertOk()->assertSee("delete-photo-{$cover->id}", false);
        $this->actingAs($this->user('admin@terra.rw'))->get("/admin/properties/{$property->id}")->assertOk()->assertSee('Delete photo');

        // Another agent cannot delete it; a client cannot reach the route at all.
        $this->actingAs($this->user('eric@terra.rw'))->delete("/properties/{$property->id}/images/{$cover->id}")->assertForbidden();
        $this->actingAs($this->user('client@terra.rw'))->delete("/properties/{$property->id}/images/{$cover->id}")->assertForbidden();

        // The listing's agent deletes the cover: file removed, next photo becomes cover.
        $this->actingAs($agent)->delete("/properties/{$property->id}/images/{$cover->id}")->assertRedirect();
        $this->assertNull($cover->fresh());
        Storage::disk('uploads')->assertMissing($path);
        $this->assertSame($second, $property->fresh()->cover_image);

        // Admin deletes the last one: cover cleared.
        $this->actingAs($this->user('admin@terra.rw'))->delete("/properties/{$property->id}/images/{$other->id}")->assertRedirect();
        $this->assertNull($property->fresh()->cover_image);

        // An image must belong to the listing in the URL.
        $img = Property::whereKeyNot($property->id)->firstOrFail()->images()->create(['path' => 'x.jpg', 'sort' => 0]);
        $this->actingAs($this->user('admin@terra.rw'))->delete("/properties/{$property->id}/images/{$img->id}")->assertNotFound();
    }

    public function test_owner_photo_upload_replace_remove(): void
    {
        Storage::fake('uploads');
        $admin = $this->user('admin@terra.rw');
        $base = ['full_name' => 'Photo Owner', 'phone' => '+250 700 111 222', 'preferred_contact' => 'phone'];

        $this->actingAs($admin)->post('/admin/owners', $base + ['photo' => UploadedFile::fake()->image('face.jpg')])->assertSessionHasNoErrors();
        $owner = PropertyOwner::where('full_name', 'Photo Owner')->firstOrFail();
        $first = $owner->photo;
        Storage::disk('uploads')->assertExists($first);
        $this->assertStringContainsString('/uploads/owners/', $owner->photo_url);
        $this->actingAs($admin)->get("/admin/owners/{$owner->id}")->assertSee($owner->photo_url, false);
        $this->actingAs($admin)->get('/admin/owners')->assertSee($owner->photo_url, false);
        $this->actingAs($admin)->get("/admin/owners/{$owner->id}/edit")->assertSee('Remove current photo');

        // Replacing deletes the old file.
        $this->actingAs($admin)->put("/admin/owners/{$owner->id}", $base + ['photo' => UploadedFile::fake()->image('new.png')]);
        $second = $owner->fresh()->photo;
        $this->assertNotSame($first, $second);
        Storage::disk('uploads')->assertMissing($first);

        // Saving without a file keeps the photo.
        $this->actingAs($admin)->put("/admin/owners/{$owner->id}", $base + ['occupation' => 'Farmer']);
        $this->assertSame($second, $owner->fresh()->photo);

        // Non-images are rejected.
        $this->actingAs($admin)->put("/admin/owners/{$owner->id}", $base + ['photo' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertSessionHasErrors('photo');

        // Remove photo.
        $this->actingAs($admin)->put("/admin/owners/{$owner->id}", $base + ['remove_photo' => 1]);
        $this->assertNull($owner->fresh()->photo);
        Storage::disk('uploads')->assertMissing($second);

        // Deleting the owner removes the file too.
        $this->actingAs($admin)->put("/admin/owners/{$owner->id}", $base + ['photo' => UploadedFile::fake()->image('again.jpg')]);
        $third = $owner->fresh()->photo;
        $this->actingAs($admin)->delete("/admin/owners/{$owner->id}")->assertRedirect('/admin/owners');
        Storage::disk('uploads')->assertMissing($third);
    }

    public function test_owner_delete_buttons_and_rules(): void
    {
        $admin = $this->user('admin@terra.rw');
        $withListings = PropertyOwner::has('properties')->firstOrFail();
        $this->actingAs($admin)->get('/admin/owners')->assertOk()->assertSee(route('admin.owners.destroy', $withListings), false);
        $this->actingAs($admin)->get("/admin/owners/{$withListings->id}")->assertOk()->assertSee('Has listings');

        // Owner with listings is protected, with a friendly message instead of an error page.
        $this->actingAs($admin)->from('/admin/owners')->delete("/admin/owners/{$withListings->id}")->assertRedirect('/admin/owners')->assertSessionHas('error');
        $this->assertNotNull($withListings->fresh());

        $free = PropertyOwner::create(['full_name' => 'Spare Owner', 'phone' => '+250 700 555 555']);
        $this->actingAs($admin)->delete("/admin/owners/{$free->id}")->assertRedirect('/admin/owners');
        $this->assertNull($free->fresh());
    }

    public function test_admin_can_delete_property_without_deals_only(): void
    {
        $admin = $this->user('admin@terra.rw');
        $free = Property::doesntHave('transactions')->firstOrFail();
        $withDeal = Property::has('transactions')->firstOrFail();

        $this->actingAs($admin)->get("/admin/properties/{$free->id}")->assertOk()
            ->assertSee(route('admin.properties.destroy', $free), false);
        $this->actingAs($admin)->get("/admin/properties/{$withDeal->id}")->assertOk()
            ->assertDontSee('action="'.route('admin.properties.destroy', $withDeal).'"', false);
        $this->actingAs($admin)->get('/admin/properties')->assertOk()->assertSee('title="Delete"', false);

        $this->actingAs($admin)->delete("/admin/properties/{$free->id}")->assertRedirect('/admin/properties');
        $this->assertModelMissing($free);

        $this->actingAs($admin)->from("/admin/properties/{$withDeal->id}")->delete("/admin/properties/{$withDeal->id}")
            ->assertRedirect("/admin/properties/{$withDeal->id}")->assertSessionHas('error');
        $this->assertModelExists($withDeal);

        $this->actingAs($this->user('agent@terra.rw'))->delete("/admin/properties/{$withDeal->id}")->assertForbidden();
    }
}
