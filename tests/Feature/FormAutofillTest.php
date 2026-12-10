<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FormAutofillTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function admin(): User
    {
        return User::where('email', 'admin@terra.rw')->firstOrFail();
    }

    public function test_forms_carry_autofill_data_for_related_records(): void
    {
        $owner = PropertyOwner::firstOrFail();
        $this->actingAs($this->admin())->get('/admin/properties/create')->assertOk()
            ->assertSee('data-autofill', false)
            ->assertSee(e('"owner[full_name]":'.json_encode($owner->full_name)), false);

        $property = Property::where('status', 'approved')->firstOrFail();
        $this->actingAs($this->admin())->get('/admin/transactions/create')->assertOk()
            ->assertSee(e('"amount":'.(int) $property->price), false);
    }

    public function test_picking_an_existing_owner_saves_edits_to_that_owner(): void
    {
        $owner = PropertyOwner::firstOrFail();
        $count = PropertyOwner::count();

        $this->actingAs($this->admin())->post('/admin/properties', [
            'title' => 'Autofill test house', 'description' => 'A house used to check the owner autofill flow.',
            'type' => 'house', 'purpose' => 'sale', 'price' => 50000000, 'district' => Property::DISTRICTS[0],
            'status' => 'approved', 'commission_rate' => 5,
            'owner_id' => $owner->id,
            'owner' => ['full_name' => $owner->full_name, 'phone' => $owner->phone, 'best_time_to_call' => 'Mornings only'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $property = Property::where('title', 'Autofill test house')->firstOrFail();
        $this->assertSame($owner->id, $property->owner_id);
        $this->assertSame('Mornings only', $owner->fresh()->best_time_to_call);
        $this->assertSame($count, PropertyOwner::count());
    }
}
