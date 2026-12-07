<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PlatformModulesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_new_pages_render_for_each_role(): void
    {
        $client = $this->user('client@terra.rw');
        $agent = $this->user('agent@terra.rw');
        $partner = $this->user('partner@terra.rw');
        $admin = $this->user('admin@terra.rw');
        $conv = Conversation::where('client_id', $client->id)->first();
        $agentLead = $agent->assignedLeads()->first();

        foreach (['/valuation', '/compare', '/properties?view=map', '/properties?view=map&purpose=rent'] as $url) {
            $this->get($url)->assertOk();
        }

        $map = [
            [$client, ['/notifications', '/notifications?filter=unread', '/messages', "/messages/{$conv->id}", '/client/searches', '/client', '/compare']],
            [$agent, ['/notifications', '/messages', '/crm/pipeline', '/crm/pipeline?priority=high', "/crm/leads/{$agentLead->id}", '/agent/appointments?tab=calendar', '/agent/appointments?tab=calendar&month=2026-01', '/agent/appointments?tab=calendar&month=bogus']],
            [$partner, ['/notifications', '/messages', '/crm/pipeline', '/partner/appointments?tab=calendar']],
            [$admin, ['/notifications', '/crm/pipeline', '/admin/settings']],
        ];
        foreach ($map as [$u, $urls]) {
            foreach ($urls as $url) {
                $res = $this->actingAs($u)->get($url);
                $this->assertSame(200, $res->status(), "{$u->email} GET $url returned {$res->status()}");
            }
        }

        $this->actingAs($admin)->get('/messages')->assertForbidden();
        $this->actingAs($client)->get('/crm/pipeline')->assertForbidden();
    }

    public function test_offer_flow_sends_notifications(): void
    {
        $client = $this->user('client@terra.rw');
        $property = Property::published()->whereNotNull('agent_id')->whereNull('partner_id')
            ->whereDoesntHave('offers', fn ($q) => $q->where('client_id', $client->id)->whereIn('status', ['pending', 'countered']))->firstOrFail();
        $agent = $property->agent;
        $before = $agent->notifications()->count();

        $this->actingAs($client)->post("/client/offers/{$property->id}", ['amount' => 1000, 'payment_method' => 'cash'])->assertRedirect();
        $this->assertSame($before + 1, $agent->fresh()->notifications()->count());
        $this->assertSame('New offer received', $agent->notifications()->latest()->first()->data['title']);

        $offer = $client->clientOffers()->latest('id')->first();
        $this->actingAs($agent)->patch("/agent/offers/{$offer->id}", ['action' => 'counter', 'counter_amount' => 2000])->assertRedirect();
        $this->assertSame('You received a counter-offer', $client->notifications()->latest()->first()->data['title']);

        // Opening a notification marks it read and follows its link
        $n = $client->unreadNotifications()->latest()->first();
        $this->actingAs($client)->get("/notifications/{$n->id}")->assertRedirect($n->data['url']);
        $this->assertNotNull($n->fresh()->read_at);
    }

    public function test_messaging_between_client_and_agent(): void
    {
        $client = $this->user('client@terra.rw');
        $property = Property::published()->whereNotNull('agent_id')->firstOrFail();
        $agent = $property->agent;

        $existing = Conversation::where(['client_id' => $client->id, 'agent_id' => $agent->id, 'property_id' => $property->id])->first();
        $unreadBefore = $existing ? $existing->unreadFor($agent) : 0;

        $this->actingAs($client)->post('/messages/start', ['property_id' => $property->id, 'body' => 'Is parking included?'])->assertRedirect();
        $conv = Conversation::where(['client_id' => $client->id, 'agent_id' => $agent->id, 'property_id' => $property->id])->firstOrFail();
        $this->assertSame($unreadBefore + 1, $conv->unreadFor($agent));
        $this->assertSame('New message from '.$client->name, $agent->notifications()->latest()->first()->data['title']);

        $this->actingAs($agent)->get("/messages/{$conv->id}")->assertOk()->assertSee('Is parking included?');
        $this->assertSame(0, $conv->unreadFor($agent));
        $count = $conv->messages()->count();
        $this->actingAs($agent)->post("/messages/{$conv->id}", ['body' => 'Yes, two spaces.'])->assertRedirect();
        $this->assertSame($count + 1, $conv->messages()->count());

        // Outsiders cannot read the thread
        $this->actingAs($this->user('partner@terra.rw'))->get("/messages/{$conv->id}")->assertForbidden();
    }

    public function test_deal_documents_upload_visibility_and_download(): void
    {
        Storage::fake('uploads');
        $t = Transaction::whereNotNull('client_id')->whereNotNull('agent_id')->whereNull('partner_id')->firstOrFail();
        $agent = User::find($t->agent_id);
        $client = User::find($t->client_id);

        $this->actingAs($agent)->post("/transactions/{$t->id}/documents", [
            'title' => 'Sale agreement', 'category' => 'contract', 'file' => UploadedFile::fake()->create('agreement.pdf', 120, 'application/pdf'), 'visible_to_client' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->actingAs($agent)->post("/transactions/{$t->id}/documents", [
            'title' => 'Commission memo', 'category' => 'other', 'file' => UploadedFile::fake()->create('memo.pdf', 20, 'application/pdf'),
        ])->assertRedirect();

        [$shared, $internal] = [$t->documents()->where('title', 'Sale agreement')->first(), $t->documents()->where('title', 'Commission memo')->first()];
        $this->assertTrue($shared->visible_to_client);
        $this->assertFalse($internal->visible_to_client);
        Storage::disk('uploads')->assertExists($shared->path);
        $this->assertStringStartsWith("transaction-documents/{$t->id}/", $shared->path);

        $this->actingAs($client)->get("/transactions/{$t->id}/documents/{$shared->id}")->assertOk();
        $this->actingAs($client)->get("/transactions/{$t->id}/documents/{$internal->id}")->assertForbidden();
        $this->actingAs($this->user('partner@terra.rw'))->get("/transactions/{$t->id}/documents/{$shared->id}")->assertNotFound();

        // Client page lists only shared documents
        $this->actingAs($client)->get("/client/transactions/{$t->id}")->assertOk()->assertSee('Sale agreement')->assertDontSee('Commission memo');
    }

    public function test_crm_board_move_and_activity_log(): void
    {
        $agent = $this->user('agent@terra.rw');
        $lead = $agent->assignedLeads()->where('status', 'new')->firstOrFail();

        $this->actingAs($agent)->postJson("/crm/leads/{$lead->id}/status", ['status' => 'qualified'])->assertStatus(405);
        $this->actingAs($agent)->patchJson("/crm/leads/{$lead->id}/status", ['status' => 'qualified'])->assertOk()->assertJson(['status' => 'qualified']);
        $this->assertSame('qualified', $lead->fresh()->status);
        $this->assertSame('status_change', $lead->activities()->first()->type);

        $this->actingAs($agent)->post("/crm/leads/{$lead->id}/activities", ['type' => 'call', 'body' => 'Discussed budget', 'next_follow_up' => now()->addDays(2)->toDateString()])->assertRedirect();
        $this->assertSame(now()->addDays(2)->toDateString(), $lead->fresh()->next_follow_up->toDateString());

        // Another agent cannot touch it
        $other = User::role('agent')->whereKeyNot($agent->id)->whereNull('partner_id')->firstOrFail();
        $this->actingAs($other)->patchJson("/crm/leads/{$lead->id}/status", ['status' => 'lost'])->assertForbidden();
        $this->actingAs($other)->get("/crm/leads/{$lead->id}")->assertForbidden();
    }

    public function test_compare_saved_search_valuation_and_search(): void
    {
        $props = Property::published()->take(5)->get();
        foreach ($props->take(4) as $p) {
            $this->post("/compare/{$p->id}")->assertRedirect();
        }
        $this->post("/compare/{$props[4]->id}")->assertSessionHas('warning');
        $this->get('/compare')->assertOk()->assertSee($props[0]->title)->assertSee('Price per m²');

        $client = $this->user('client@terra.rw');
        $this->actingAs($client)->post('/client/searches', ['purpose' => 'sale', 'district' => 'Gasabo', 'name' => 'My search'])->assertRedirect();
        $search = $client->savedSearches()->where('name', 'My search')->firstOrFail();
        $this->assertSame(['purpose' => 'sale', 'district' => 'Gasabo'], $search->filters);
        $this->actingAs($client)->get("/client/searches/{$search->id}")->assertRedirect(route('properties.index', ['purpose' => 'sale', 'district' => 'Gasabo']));

        auth()->logout();
        $this->post('/valuation', ['name' => 'Alice Seller', 'phone' => '+250 788 123 456', 'type' => 'house', 'purpose' => 'sell', 'district' => 'Kicukiro', 'bedrooms' => 4])->assertRedirect('/valuation');
        $lead = Lead::where('name', 'Alice Seller')->firstOrFail();
        $this->assertSame('sell', $lead->interest);
        $this->assertSame('high', $lead->priority);
        $this->assertTrue($this->user('admin@terra.rw')->notifications()->where('data', 'like', '%New valuation request%')->exists());

        $this->actingAs($this->user('admin@terra.rw'))->getJson('/search?q=Alice')->assertOk()->assertJsonFragment(['title' => 'Alice Seller']);
        $this->actingAs($client)->getJson('/search?q=Alice')->assertOk()->assertJsonMissing(['title' => 'Alice Seller']);
    }

    public function test_client_can_review_agent_after_completed_deal(): void
    {
        $t = Transaction::where('status', 'completed')->whereNotNull('client_id')->whereNotNull('agent_id')->firstOrFail();
        $client = User::find($t->client_id);

        $this->actingAs($client)->post("/client/transactions/{$t->id}/review", ['rating' => 3, 'comment' => 'Decent service'])->assertRedirect();
        $this->assertSame(3, $t->fresh()->review->rating);
        $this->get("/agents/{$t->agent_id}")->assertOk()->assertSee('Decent service');

        $open = Transaction::where('status', '!=', 'completed')->where('client_id', $client->id)->first();
        if ($open) {
            $this->actingAs($client)->post("/client/transactions/{$open->id}/review", ['rating' => 5])->assertStatus(422);
        }
        $this->actingAs($this->user('agent@terra.rw'))->post("/client/transactions/{$t->id}/review", ['rating' => 5])->assertForbidden();
    }
}
