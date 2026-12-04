<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IndependentOperatorsTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function listing(array $overrides = []): array
    {
        return $overrides + [
            'title' => 'Bright apartment in Kicukiro', 'description' => 'A bright two-bedroom apartment close to shops and transport.',
            'type' => 'apartment', 'purpose' => 'rent', 'price' => 450000, 'district' => 'Kicukiro', 'location' => 'Niboye',
            'bedrooms' => 2, 'bathrooms' => 1, 'owner' => ['full_name' => 'Owner One', 'phone' => '+250 700 123 456'],
        ];
    }

    public function test_super_admin_pages_render_and_are_locked_for_regular_admins(): void
    {
        $super = $this->user('admin@terra.rw');
        $ops = $this->user('ops@terra.rw');
        $plan = SubscriptionPlan::first();
        $sub = Subscription::first();

        foreach (['/admin/plans', '/admin/plans/create', "/admin/plans/{$plan->id}/edit", '/admin/subscriptions', '/admin/subscriptions/create', "/admin/subscriptions/{$sub->id}/edit", '/admin/settings', '/admin/users?kind=independent'] as $url) {
            $this->actingAs($super)->get($url)->assertOk();
        }

        // Regular admin: operational pages yes, super-admin areas no.
        $this->actingAs($ops)->get('/admin/subscriptions')->assertOk();
        $this->actingAs($ops)->get('/admin/plans')->assertForbidden();
        $this->actingAs($ops)->get('/admin/settings')->assertForbidden();
        $this->actingAs($ops)->delete("/admin/subscriptions/{$sub->id}")->assertForbidden();
        $this->actingAs($ops)->get("/admin/users/{$super->id}/edit")->assertForbidden();
        $this->actingAs($ops)->post('/admin/users', ['name' => 'X', 'email' => 'x@x.rw', 'password' => 'Password123!', 'role' => 'admin', 'status' => 'active', 'commission_rate' => 0])->assertForbidden();
    }

    public function test_last_super_admin_cannot_be_removed(): void
    {
        $super = $this->user('admin@terra.rw');
        $ops = $this->user('ops@terra.rw');
        $this->actingAs($super)->patch("/admin/users/{$super->id}/status", ['status' => 'suspended'])->assertStatus(422);

        // Promote ops, then ops may demote the original.
        $this->actingAs($super)->put("/admin/users/{$ops->id}", ['name' => $ops->name, 'email' => $ops->email, 'role' => 'admin', 'status' => 'active', 'commission_rate' => 0, 'is_super_admin' => 1])->assertRedirect();
        $this->assertTrue($ops->fresh()->isSuperAdmin());
    }

    public function test_plan_crud(): void
    {
        $super = $this->user('admin@terra.rw');
        $data = ['name' => 'Agent Lite', 'audience' => 'agent', 'price' => 15000, 'duration_days' => 30, 'max_listings' => 5, 'max_subcontractors' => 3, 'platform_fee' => 25, 'is_active' => 1];

        $this->actingAs($super)->post('/admin/plans', $data)->assertRedirect('/admin/plans');
        $plan = SubscriptionPlan::where('name', 'Agent Lite')->firstOrFail();
        $this->assertSame(0, $plan->max_subcontractors);

        $this->actingAs($super)->put("/admin/plans/{$plan->id}", ['name' => 'Agent Lite+', 'price' => 20000] + $data)->assertRedirect();
        $this->assertSame('Agent Lite+', $plan->fresh()->name);

        $this->actingAs($super)->delete("/admin/plans/{$plan->id}")->assertRedirect();
        $this->assertNull(SubscriptionPlan::find($plan->id));

        // Plans with subscriptions are protected.
        $used = SubscriptionPlan::has('subscriptions')->first();
        $this->actingAs($super)->delete("/admin/plans/{$used->id}")->assertRedirect();
        $this->assertNotNull($used->fresh());
    }

    public function test_subscription_crud(): void
    {
        $super = $this->user('admin@terra.rw');
        $pending = $this->user('fabrice@newpartner.rw');
        $plan = SubscriptionPlan::where('slug', 'professional')->first();

        $this->actingAs($super)->post('/admin/subscriptions', ['user_id' => $pending->id, 'subscription_plan_id' => $plan->id, 'status' => 'active', 'payment_reference' => 'MANUAL-1'])->assertRedirect('/admin/subscriptions');
        $sub = $pending->subscriptions()->where('payment_reference', 'MANUAL-1')->firstOrFail();
        $this->assertEquals($plan->price, $sub->amount);
        $this->assertNotNull($sub->ends_at);
        $this->assertSame('active', $pending->fresh()->status);

        $this->actingAs($super)->put("/admin/subscriptions/{$sub->id}", ['user_id' => $pending->id, 'subscription_plan_id' => $plan->id, 'status' => 'cancelled', 'amount' => 1000])->assertRedirect();
        $this->assertSame('cancelled', $sub->fresh()->status);
        $this->assertSame('pending', $pending->fresh()->status);

        $this->actingAs($super)->delete("/admin/subscriptions/{$sub->id}")->assertRedirect();
        $this->assertNull(Subscription::find($sub->id));

        // Clients cannot be given a subscription.
        $this->actingAs($super)->post('/admin/subscriptions', ['user_id' => $this->user('client@terra.rw')->id, 'subscription_plan_id' => $plan->id, 'status' => 'active'])->assertSessionHasErrors('user_id');
    }

    public function test_independent_agent_operates_on_their_own(): void
    {
        $indie = $this->user('bosco@independent.rw');
        foreach (['/agent', '/agent/subscription', '/agent/properties', '/agent/properties/create', '/agent/leads', '/agent/transactions', '/agent/commissions'] as $url) {
            $this->actingAs($indie)->get($url)->assertOk();
        }
        // Staff agents have no subscription page.
        $this->actingAs($this->user('agent@terra.rw'))->get('/agent/subscription')->assertNotFound();

        // Listings go live without approval.
        $this->actingAs($indie)->post('/agent/properties', $this->listing())->assertRedirect('/agent/properties');
        $this->assertSame('approved', Property::where('agent_id', $indie->id)->latest('id')->value('status'));

        // Not part of Terra's round-robin.
        $this->actingAs($this->user('admin@terra.rw'))->post('/admin/leads/auto-assign');
        $this->assertSame(0, $indie->assignedLeads()->count());
    }

    public function test_independent_agent_commission_split(): void
    {
        $indie = $this->user('bosco@independent.rw');
        $property = Property::create(['title' => 'Indie listing', 'slug' => 'indie-listing', 'description' => str_repeat('x', 30), 'type' => 'apartment', 'purpose' => 'sale',
            'price' => 100000000, 'district' => 'Kicukiro', 'location' => 'Niboye', 'agent_id' => $indie->id, 'status' => 'approved', 'commission_rate' => 5]);
        $tx = Transaction::create(['property_id' => $property->id, 'agent_id' => $indie->id, 'client_id' => $this->user('client@terra.rw')->id,
            'type' => 'sale', 'amount' => 100000000, 'commission_rate' => 5]);
        $tx->generateCommissions();

        // Solo Agent plan: Terra keeps 20% of the 5,000,000 commission.
        $this->assertEquals(4000000, $tx->commissions()->where('beneficiary', 'agent')->value('amount'));
        $this->assertEquals(1000000, $tx->commissions()->where('beneficiary', 'company')->value('amount'));
    }

    public function test_independent_agent_registration_and_expiry_lock(): void
    {
        $plan = SubscriptionPlan::where('audience', 'agent')->firstOrFail();
        $this->post('/register', ['account_type' => 'agent', 'name' => 'Solo Sam', 'email' => 'sam@x.rw', 'phone' => '0788', 'plan_id' => $plan->id, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertRedirect('/dashboard');
        $sam = User::where('email', 'sam@x.rw')->firstOrFail();
        $this->assertTrue($sam->isIndependentAgent());
        $this->actingAs($sam)->get('/agent')->assertRedirect('/agent/subscription');
        auth()->logout();

        // Partner plans cannot be bought by agents.
        $partnerPlan = SubscriptionPlan::where('audience', 'partner')->first();
        $this->post('/register', ['account_type' => 'agent', 'name' => 'Bad', 'email' => 'bad@x.rw', 'phone' => '0788', 'plan_id' => $partnerPlan->id, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors('plan_id');

        // Expired subscription locks the room.
        $indie = $this->user('bosco@independent.rw');
        $indie->activeSubscription->update(['ends_at' => now()->subDay()]);
        $this->actingAs($indie->fresh())->get('/agent')->assertRedirect('/agent/subscription');
        $this->assertSame('pending', $indie->fresh()->status);
    }

    public function test_super_admin_can_sign_in_as_user_and_back(): void
    {
        $super = $this->user('admin@terra.rw');
        $partner = $this->user('partner@terra.rw');

        $this->actingAs($super)->post("/admin/users/{$partner->id}/impersonate")->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($partner);
        $this->get('/partner')->assertOk()->assertSee('Back to super admin');

        $this->post('/impersonate/leave')->assertRedirect('/admin/users');
        $this->assertAuthenticatedAs($super);

        $this->actingAs($this->user('ops@terra.rw'))->post("/admin/users/{$partner->id}/impersonate")->assertForbidden();
    }
}
