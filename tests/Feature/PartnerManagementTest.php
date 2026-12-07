<?php

namespace Tests\Feature;

use App\Models\SubscriptionPlan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PartnerManagementTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function payload(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Alice Partner', 'company_name' => 'Alice Homes', 'phone' => '+250 788 999 001',
            'email' => 'alice@homes.rw', 'password' => 'Password123!', 'location' => 'Huye',
        ];
    }

    public function test_partner_pages_render_for_admins(): void
    {
        $partner = $this->user('partner@terra.rw');
        foreach (['admin@terra.rw', 'ops@terra.rw'] as $email) {
            foreach (['/admin/partners', '/admin/partners?status=pending&sort=recent&q=Ikaze', '/admin/partners/create', "/admin/partners/{$partner->id}", "/admin/partners/{$partner->id}/edit"] as $url) {
                $this->actingAs($this->user($email))->get($url)->assertOk();
            }
        }
        $this->actingAs($this->user('admin@terra.rw'))->get('/admin/partners')->assertSee('Ikaze Realty');
        $this->actingAs($this->user('partner@terra.rw'))->get('/admin/partners')->assertForbidden();
        // Non-partners are not served by the partner pages.
        $this->actingAs($this->user('admin@terra.rw'))->get('/admin/partners/'.$this->user('client@terra.rw')->id)->assertNotFound();
    }

    public function test_create_partner_with_active_subscription(): void
    {
        $plan = SubscriptionPlan::where('slug', 'starter')->first();
        $this->actingAs($this->user('admin@terra.rw'))
            ->post('/admin/partners', $this->payload(['plan_id' => $plan->id, 'subscription_status' => 'active', 'payment_reference' => 'MP-1', 'auto_publish' => 1]))
            ->assertSessionHasNoErrors()->assertRedirect();

        $p = $this->user('alice@homes.rw');
        $this->assertTrue($p->isPartner());
        $this->assertSame('active', $p->status);
        $this->assertTrue($p->auto_publish);
        $this->assertSame($plan->id, $p->activeSubscription->subscription_plan_id);
        $this->actingAs($p)->get('/partner')->assertOk();
    }

    public function test_create_partner_without_subscription_is_pending(): void
    {
        $this->actingAs($this->user('admin@terra.rw'))->post('/admin/partners', $this->payload())->assertRedirect();
        $p = $this->user('alice@homes.rw');
        $this->assertSame('pending', $p->status);
        $this->actingAs($p)->get('/partner')->assertRedirect('/partner/subscription');

        // Agent-only plans cannot be given to partners.
        $agentPlan = SubscriptionPlan::where('audience', 'agent')->first();
        $this->actingAs($this->user('admin@terra.rw'))->post('/admin/partners', $this->payload(['email' => 'b@b.rw', 'plan_id' => $agentPlan->id, 'subscription_status' => 'active']))
            ->assertSessionHasErrors('plan_id');
    }

    public function test_update_partner(): void
    {
        $partner = $this->user('partner@terra.rw');
        $this->actingAs($this->user('admin@terra.rw'))->put("/admin/partners/{$partner->id}", $this->payload([
            'email' => $partner->email, 'company_name' => 'Ikaze Realty Ltd', 'password' => '', 'status' => 'active',
        ]))->assertSessionHasNoErrors()->assertRedirect("/admin/partners/{$partner->id}");
        $this->assertSame('Ikaze Realty Ltd', $partner->fresh()->company_name);
        $this->assertFalse($partner->fresh()->auto_publish); // super admin left the box unticked

        // Cannot activate a partner with no active subscription.
        $pending = $this->user('fabrice@newpartner.rw');
        $this->actingAs($this->user('admin@terra.rw'))->put("/admin/partners/{$pending->id}", $this->payload(['email' => $pending->email, 'password' => '', 'status' => 'active']))
            ->assertSessionHasErrors('status');

        // A regular admin cannot change the auto-publish switch.
        $this->actingAs($this->user('ops@terra.rw'))->put("/admin/partners/{$partner->id}", $this->payload(['email' => $partner->email, 'password' => '', 'status' => 'active', 'auto_publish' => 1]));
        $this->assertFalse($partner->fresh()->auto_publish);
    }

    public function test_delete_partner_rules(): void
    {
        $admin = $this->user('admin@terra.rw');

        // Partner with deals and a team is protected.
        $busy = $this->user('partner@terra.rw');
        $this->actingAs($admin)->delete("/admin/partners/{$busy->id}")->assertRedirect();
        $this->assertNotNull($busy->fresh());

        // A new partner with no history can be deleted, subscriptions included.
        $this->actingAs($admin)->post('/admin/partners', $this->payload(['plan_id' => SubscriptionPlan::first()->id, 'subscription_status' => 'pending']));
        $new = $this->user('alice@homes.rw');
        $this->actingAs($admin)->delete("/admin/partners/{$new->id}")->assertRedirect('/admin/partners');
        $this->assertNull(User::find($new->id));
        $this->assertSame(0, \App\Models\Subscription::where('user_id', $new->id)->count());
    }
}
