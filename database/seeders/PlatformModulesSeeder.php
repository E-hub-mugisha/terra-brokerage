<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Lead;
use App\Models\Property;
use App\Models\Review;
use App\Models\SavedSearch;
use App\Models\Transaction;
use App\Models\User;
use App\Notifications\PlatformAlert;
use Illuminate\Database\Seeder;

/** Demo content for messaging, reviews, CRM activity, saved searches, notifications and map pins. */
class PlatformModulesSeeder extends Seeder
{
    /** Neighbourhood centres used to pin demo listings precisely on the map. */
    private const SECTOR_COORDS = [
        'Kimihurura' => [-1.9536, 30.0925], 'Nyarutarama' => [-1.9380, 30.1030], 'Kacyiru' => [-1.9420, 30.0870],
        'Remera' => [-1.9570, 30.1100], 'Kibagabaga' => [-1.9300, 30.1150], 'Kicukiro' => [-1.9750, 30.1050],
        'Gisozi' => [-1.9220, 30.0600], 'Kanombe' => [-1.9700, 30.1400], 'Kagarama' => [-1.9900, 30.1000],
        'Nyamirambo' => [-1.9800, 30.0450], 'Kiyovu' => [-1.9510, 30.0620],
    ];

    public function run(): void
    {
        // ---- Exact map coordinates where the sector is known ----
        Property::whereNull('latitude')->get()->each(function (Property $p) {
            foreach (self::SECTOR_COORDS as $sector => [$lat, $lng]) {
                if ($p->sector && stripos($p->sector, $sector) !== false) {
                    $h = crc32($p->reference);
                    $p->update(['latitude' => $lat + (($h % 60) - 30) / 10000, 'longitude' => $lng + ((($h >> 6) % 60) - 30) / 10000]);
                    break;
                }
            }
        });

        $client = User::where('email', 'client@terra.rw')->first();
        $agent = User::where('email', 'agent@terra.rw')->first();
        $partner = User::where('email', 'partner@terra.rw')->first();
        $admin = User::where('email', 'admin@terra.rw')->first();

        // ---- Conversations ----
        $threads = [
            [$agent, [
                ['c', 'Hello! Is the villa still available? I would like to know if the price is negotiable.', 26],
                ['a', 'Hi Moses, yes it is available. The owner is open to reasonable offers for a quick sale.', 25],
                ['c', 'Great. Does it have a backup water tank? Water cuts are frequent in my current area.', 25],
                ['a', 'Yes — a 10,000 L tank plus a booster pump. I can show you on Saturday at 10:00 if that works.', 24],
                ['c', 'Saturday works. See you then!', 3],
            ]],
            [$partner, [
                ['c', 'Good afternoon, could you share the title deed number for this plot before I visit?', 50],
                ['a', 'Of course. I\'ll upload a copy to your deal room once the viewing is confirmed.', 48],
            ]],
        ];
        foreach ($threads as [$staff, $msgs]) {
            $property = Property::published()->where(fn ($q) => $q->where('agent_id', $staff->id)->orWhere('partner_id', $staff->id))->first();
            if (! $property || ! $client) {
                continue;
            }
            $conv = Conversation::firstOrCreate(['property_id' => $property->id, 'client_id' => $client->id, 'agent_id' => $staff->id]);
            foreach ($msgs as $i => [$who, $body, $hoursAgo]) {
                $at = now()->subHours($hoursAgo);
                $isLast = $i === count($msgs) - 1;
                $conv->messages()->create([
                    'user_id' => $who === 'c' ? $client->id : $staff->id, 'body' => $body,
                    // Leave the newest message unread for its recipient so badges show.
                    'read_at' => $isLast ? null : $at->copy()->addMinutes(20),
                    'created_at' => $at, 'updated_at' => $at,
                ]);
                $conv->update(['last_message_at' => $at]);
            }
        }

        // ---- Reviews on completed deals ----
        $comments = [
            [5, 'Professional from the first call to the handover. Every document was ready on time and the negotiation saved us a lot.'],
            [5, 'Very responsive on WhatsApp and honest about the property\'s pros and cons. Highly recommend.'],
            [4, 'Smooth process overall. The notary appointment was delayed once, but we were kept informed.'],
            [5, 'Found us the right home within two weeks. Knows Kigali neighbourhoods extremely well.'],
            [4, 'Good communication and fair advice on pricing.'],
        ];
        Transaction::where('status', 'completed')->whereNotNull('agent_id')->whereNotNull('client_id')->get()
            ->each(function (Transaction $t, $i) use ($comments) {
                [$rating, $comment] = $comments[$i % count($comments)];
                Review::firstOrCreate(['transaction_id' => $t->id], [
                    'agent_id' => $t->agent_id, 'client_id' => $t->client_id, 'rating' => $rating, 'comment' => $comment,
                    'created_at' => ($t->closed_at ?? now())->copy()->addDays(2),
                ]);
            });

        // ---- CRM activity log ----
        $scripts = [
            ['call', 'Intro call — confirmed budget and preferred area. Sending 3 matching listings on WhatsApp.'],
            ['whatsapp', 'Shared brochures for 3 properties. Client liked the second option.'],
            ['meeting', 'Met at the office to discuss financing options with a partner bank.'],
            ['email', 'Sent comparable sales report for the neighbourhood.'],
            ['note', 'Prefers viewings on weekends. Decision maker is the spouse — include both in calls.'],
        ];
        Lead::whereNotNull('assigned_to')->whereNotIn('status', ['new'])->take(14)->get()->each(function (Lead $lead, $i) use ($scripts) {
            foreach (array_slice($scripts, $i % 3, 2 + $i % 2) as $j => [$type, $body]) {
                $at = $lead->created_at->copy()->addDays($j * 3 + 1);
                if ($at->isFuture()) {
                    $at = now()->subHours(($j + 1) * 7);
                }
                $lead->activities()->create(['type' => $type, 'body' => $body, 'user_id' => $lead->assigned_to, 'created_at' => $at, 'updated_at' => $at]);
            }
        });

        // ---- Saved searches ----
        if ($client) {
            SavedSearch::firstOrCreate(['user_id' => $client->id, 'name' => 'Family homes in Gasabo'], [
                'filters' => ['purpose' => 'sale', 'district' => 'Gasabo', 'bedrooms' => 3], 'last_checked_at' => now()->subDays(40),
            ]);
            SavedSearch::firstOrCreate(['user_id' => $client->id, 'name' => 'Rentals under 1.5M'], [
                'filters' => ['purpose' => 'rent', 'max_price' => 1500000], 'last_checked_at' => now()->subDays(2),
            ]);
        }

        // ---- Notifications ----
        $feed = [
            $client?->id => [
                ['Viewing confirmed', 'Saturday 10:00 with '.$agent?->name.'.', route('client.appointments'), 'calendar-check', 'success', 3],
                ['You received a counter-offer', 'The agent replied to your offer — review it in Offers.', route('client.offers'), 'arrow-left-right', 'orange', 30],
                ['New message from '.$agent?->name, 'Yes — a 10,000 L tank plus a booster pump…', route('messages.index'), 'chat-left-text', 'info', 24],
            ],
            $agent?->id => [
                ['New viewing request', $client?->name.' wants to view one of your listings.', route('agent.appointments.index'), 'calendar-plus', 'orange', 2],
                ['New lead assigned', 'Thierry Manzi · Rent · from Terra admin.', route('crm.board'), 'person-plus', 'orange', 20],
                ['New 5★ review', 'Professional from the first call to the handover…', route('agents.show', $agent ?? 0), 'star', 'orange', 70],
            ],
            $partner?->id => [
                ['Listing approved', 'Your latest submission is now live on the marketplace.', route('partner.properties.index'), 'patch-check', 'success', 8],
                ['New message from '.$client?->name, 'Could you share the title deed number…', route('messages.index'), 'chat-left-text', 'info', 50],
            ],
            $admin?->id => [
                ['New listing awaiting approval', 'A partner submitted a property for review.', route('admin.approvals'), 'house-add', 'orange', 4],
                ['Partner subscription request', 'Confirm payment to activate the partner room.', route('admin.subscriptions.index'), 'patch-check', 'orange', 30],
            ],
        ];
        foreach ($feed as $userId => $items) {
            $u = User::find($userId);
            if (! $u) {
                continue;
            }
            foreach ($items as $k => [$title, $body, $url, $icon, $tone, $hoursAgo]) {
                $u->notify(new PlatformAlert($title, $body, $url, $icon, $tone));
                $n = $u->notifications()->latest()->first();
                $n->forceFill(['created_at' => now()->subHours($hoursAgo), 'read_at' => $k > 1 ? now()->subHours($hoursAgo - 1) : null])->save();
            }
        }
    }
}
