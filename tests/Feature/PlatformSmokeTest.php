<?php

namespace Tests\Feature;

use App\Models\Commission;
use App\Models\Lead;
use App\Models\Offer;
use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\Subscription;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlatformSmokeTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_public_pages_render(): void
    {
        $p = Property::published()->first();
        $agent = User::role('agent')->first();
        foreach (['/', '/properties', '/properties?type=house&purpose=sale&max_price=300000000&sort=price_asc', "/properties/{$p->slug}",
            '/services', '/partners-program', '/agents', "/agents/{$agent->id}", '/contact', '/login', '/register', '/register?as=partner'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_every_room_renders_for_its_role(): void
    {
        $t = Transaction::first();
        $owner = PropertyOwner::first();
        $prop = Property::first();
        $client = $this->user('client@terra.rw');
        $agent = $this->user('agent@terra.rw');
        $partner = $this->user('partner@terra.rw');

        $agentTx = Transaction::where('agent_id', $agent->id)->first();
        $agentProp = $agent->agentProperties()->first();
        $agentClient = \App\Http\Controllers\Agent\ClientController::clientQuery($agent)->first();
        $agentLead = $agent->assignedLeads()->first();
        $partnerTx = Transaction::where('partner_id', $partner->id)->first();
        $partnerProp = $partner->partnerProperties()->first();
        $partnerLead = Lead::where('partner_id', $partner->id)->first();
        $sub = $partner->subcontractors()->first();
        $clientTx = Transaction::where('client_id', $client->id)->first();

        $map = [
            'admin@terra.rw' => ['/admin', '/admin/users', '/admin/users?role=agent', '/admin/users/create', "/admin/users/{$agent->id}/edit",
                '/admin/properties', '/admin/properties/create', "/admin/properties/{$prop->id}", "/admin/properties/{$prop->id}/edit", '/admin/approvals',
                '/admin/owners', '/admin/owners/create', "/admin/owners/{$owner->id}", "/admin/owners/{$owner->id}/edit",
                '/admin/leads', '/admin/leads?scope=unassigned', '/admin/inquiries', '/admin/transactions', '/admin/transactions/create', "/admin/transactions/{$t->id}",
                '/admin/finance', '/admin/subscriptions', '/admin/reports', '/admin/settings', '/profile'],
            'agent@terra.rw' => ['/agent', '/agent/properties', '/agent/properties/create', "/agent/properties/{$agentProp->id}/edit",
                '/agent/clients', "/agent/clients/{$agentClient->id}", '/agent/leads', '/agent/leads/create', "/agent/leads/{$agentLead->id}/edit",
                '/agent/appointments', '/agent/appointments?tab=past', '/agent/offers', '/agent/transactions', "/agent/transactions/{$agentTx->id}",
                '/agent/commissions', '/agent/performance', '/profile'],
            'partner@terra.rw' => ['/partner', '/partner/subscription', '/partner/properties', '/partner/properties/create', "/partner/properties/{$partnerProp->id}/edit",
                '/partner/subcontractors', '/partner/subcontractors/create', "/partner/subcontractors/{$sub->id}/edit", '/partner/referrals',
                '/partner/leads', '/partner/leads/create', "/partner/leads/{$partnerLead->id}/edit", '/partner/appointments', '/partner/offers',
                '/partner/transactions', "/partner/transactions/{$partnerTx->id}", '/partner/commissions', '/partner/performance'],
            'grace@ikaze.rw' => ['/agent', '/agent/properties', '/agent/leads', '/agent/commissions', '/agent/performance'],
            'client@terra.rw' => ['/client', '/client/profile', '/client/saved', '/client/inquiries', '/client/appointments', '/client/offers',
                '/client/transactions', '/properties', "/properties/{$prop->slug}"],
        ];
        if ($clientTx) {
            $map['client@terra.rw'][] = "/client/transactions/{$clientTx->id}";
        }

        foreach ($map as $email => $urls) {
            $u = $this->user($email);
            foreach ($urls as $url) {
                $res = $this->actingAs($u)->get($url);
                $this->assertContains($res->status(), [200], "$email GET $url returned {$res->status()}");
            }
        }

        // /dashboard routes each role to its own room
        foreach (['admin@terra.rw' => '/admin', 'agent@terra.rw' => '/agent', 'partner@terra.rw' => '/partner', 'client@terra.rw' => '/client'] as $email => $room) {
            $this->actingAs($this->user($email))->get('/dashboard')->assertRedirect($room);
        }

        // Role isolation
        $this->actingAs($client)->get('/admin')->assertForbidden();
        $this->actingAs($agent)->get('/partner')->assertForbidden();
        $this->actingAs($partner)->get('/agent')->assertForbidden();
    }

    public function test_pending_partner_is_sent_to_subscription_page(): void
    {
        $this->actingAs($this->user('fabrice@newpartner.rw'))->get('/partner')->assertRedirect('/partner/subscription');
        $this->actingAs($this->user('fabrice@newpartner.rw'))->get('/partner/subscription')->assertOk();
    }

    public function test_full_deal_flow_from_offer_to_commission(): void
    {
        $client = $this->user('client@terra.rw');
        $property = Property::published()->whereNull('partner_id')->where('purpose', 'sale')
            ->whereDoesntHave('offers', fn ($q) => $q->where('client_id', $client->id)->whereIn('status', ['pending', 'countered']))->firstOrFail();
        $agent = $property->agent;

        // Client books a viewing and makes an offer
        $this->actingAs($client)->post("/client/appointments/{$property->id}", ['scheduled_at' => now()->addDay()->format('Y-m-d H:i')])->assertRedirect();
        $this->actingAs($client)->post("/client/offers/{$property->id}", ['amount' => round($property->price * 0.95), 'payment_method' => 'cash'])->assertSessionHasNoErrors()->assertRedirect();
        $offer = Offer::where('client_id', $client->id)->where('property_id', $property->id)->latest('id')->firstOrFail();

        // Agent accepts → transaction opened
        $this->actingAs($agent)->patch("/agent/offers/{$offer->id}", ['action' => 'accept'])->assertRedirect();
        $tx = Transaction::where('offer_id', $offer->id)->firstOrFail();
        $this->assertSame('initiated', $tx->status);

        // Agent advances to completed → commissions split
        foreach (['documentation', 'payment_pending', 'completed'] as $s) {
            $this->actingAs($agent)->post("/transactions/{$tx->id}/advance", ['status' => $s, 'note' => "to $s"])->assertRedirect();
        }
        $tx->refresh();
        $this->assertSame('completed', $tx->status);
        $this->assertSame('sold', $property->fresh()->status);
        $this->assertEqualsWithDelta((float) $tx->commission_amount, (float) Commission::where('transaction_id', $tx->id)->sum('amount'), 0.05);
        $this->assertEqualsWithDelta($tx->commission_amount * $agent->commission_rate / 100, (float) Commission::where('transaction_id', $tx->id)->where('beneficiary', 'agent')->value('amount'), 0.05);

        // Client can track it
        $this->actingAs($client)->get("/client/transactions/{$tx->id}")->assertOk()->assertSee($tx->reference);
    }

    public function test_partner_submission_goes_through_admin_approval_and_crm(): void
    {
        $partner = $this->user('partner@terra.rw');
        $partner->update(['auto_publish' => false]); // super admin revoked self-publishing
        $admin = $this->user('admin@terra.rw');

        $this->actingAs($partner)->post('/partner/properties', [
            'title' => 'Test hillside home', 'description' => 'A lovely test home with a long description.', 'type' => 'house', 'purpose' => 'sale',
            'price' => 70000000, 'district' => 'Musanze', 'owner' => ['full_name' => 'Owner Testing', 'phone' => '+250 700 000 001', 'notes' => 'Call after 5pm'],
        ])->assertSessionHasNoErrors()->assertRedirect('/partner/properties');

        $p = Property::where('title', 'Test hillside home')->firstOrFail();
        $this->assertSame('pending', $p->status);
        $this->assertSame($partner->id, $p->partner_id);
        $this->assertSame('Owner Testing', $p->owner->full_name);

        $this->actingAs($admin)->patch("/admin/properties/{$p->id}/approve")->assertRedirect();
        $this->assertSame('approved', $p->fresh()->status);
        $this->actingAs($admin)->get("/admin/owners/{$p->owner_id}")->assertOk()->assertSee('Test hillside home')->assertSee('+250 700 000 001');
    }

    public function test_admin_actions(): void
    {
        $admin = $this->user('admin@terra.rw');
        $this->actingAs($admin)->post('/admin/leads/auto-assign')->assertRedirect();
        $this->assertSame(0, Lead::whereNull('assigned_to')->whereNull('partner_id')->count());

        $sub = Subscription::where('status', 'pending')->firstOrFail();
        $this->actingAs($admin)->patch("/admin/subscriptions/{$sub->id}/status", ['action' => 'activate'])->assertRedirect();
        $this->assertSame('active', $sub->user->fresh()->status);

        foreach (['transactions', 'properties', 'leads', 'commissions', 'owners'] as $type) {
            $this->actingAs($admin)->get("/admin/reports/export/$type")->assertOk();
        }
        $this->actingAs($admin)->put('/admin/settings', ['default_commission' => 6, 'default_agent_share' => 40, 'partner_platform_fee' => 20, 'referral_commission' => 12, 'currency' => 'RWF'])->assertRedirect();
        $this->assertEquals(12, setting('referral_commission'));
    }

    public function test_registration_as_client_and_partner(): void
    {
        $this->post('/register', ['account_type' => 'client', 'name' => 'New Buyer', 'email' => 'buyer@x.rw', 'phone' => '0788', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertRedirect('/dashboard');
        $this->assertSame('client', User::where('email', 'buyer@x.rw')->value('role'));
        auth()->logout();

        $plan = \App\Models\SubscriptionPlan::first();
        $this->post('/register', ['account_type' => 'partner', 'name' => 'New Partner', 'email' => 'np@x.rw', 'phone' => '0789', 'company_name' => 'NP Ltd', 'plan_id' => $plan->id, 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertRedirect('/dashboard');
        $u = User::where('email', 'np@x.rw')->first();
        $this->assertSame('pending', $u->status);
        $this->assertSame(1, $u->subscriptions()->where('status', 'pending')->count());
    }
}
