<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Expense;
use App\Models\Inquiry;
use App\Models\Lead;
use App\Models\Offer;
use App\Models\Property;
use App\Models\PropertyOwner;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(2026);
        $pw = Hash::make('password');
        $mk = fn (array $a) => User::create($a + ['password' => $pw, 'email_verified_at' => now(), 'status' => 'active']);

        // ---- Settings ----
        foreach ([
            'site_name' => 'Terra Brokerage', 'currency' => 'RWF', 'company_email' => 'info@terra.rw',
            'company_phone' => '+250 788 000 000', 'company_address' => 'KG 7 Ave, Kacyiru, Kigali',
            'default_commission' => 5, 'default_agent_share' => 40, 'partner_platform_fee' => 20, 'referral_commission' => 10,
        ] as $k => $v) {
            Setting::put($k, $v);
        }

        // ---- Plans ----
        $starter = SubscriptionPlan::create(['name' => 'Starter', 'slug' => 'starter', 'price' => 50000, 'duration_days' => 30, 'max_listings' => 10, 'max_subcontractors' => 2, 'platform_fee' => 25, 'features' => "Partner dashboard\nLead tracking\nEmail support"]);
        $pro = SubscriptionPlan::create(['name' => 'Professional', 'slug' => 'professional', 'price' => 120000, 'duration_days' => 30, 'max_listings' => 40, 'max_subcontractors' => 8, 'platform_fee' => 20, 'features' => "Everything in Starter\nFeatured listing requests\nPerformance analytics\nPriority support"]);
        $solo = SubscriptionPlan::create(['name' => 'Solo Agent', 'slug' => 'solo-agent', 'audience' => 'agent', 'price' => 30000, 'duration_days' => 30, 'max_listings' => 15, 'max_subcontractors' => 0, 'platform_fee' => 20, 'features' => "Your own agent room\nListings go live instantly\nOwn leads, clients & deals\nKeep 80% of commission"]);
        SubscriptionPlan::create(['name' => 'Enterprise', 'slug' => 'enterprise', 'price' => 1200000, 'duration_days' => 365, 'max_listings' => 250, 'max_subcontractors' => 40, 'platform_fee' => 15, 'features' => "Everything in Professional\nAnnual billing (2 months free)\nDedicated account manager\nCustom branding on listings"]);

        // ---- Users ----
        $admin = $mk(['name' => 'Terra Admin', 'email' => 'admin@terra.rw', 'role' => 'admin', 'is_super_admin' => true, 'phone' => '+250 788 100 100', 'commission_rate' => 0]);
        $mk(['name' => 'Operations Admin', 'email' => 'ops@terra.rw', 'role' => 'admin', 'phone' => '+250 788 100 200', 'commission_rate' => 0]);

        $agentsData = [
            ['Aline Uwase', 'agent@terra.rw', 'Residential sales', 'Gasabo', 45],
            ['Eric Mugabo', 'eric@terra.rw', 'Luxury villas', 'Kicukiro', 40],
            ['Diane Ingabire', 'diane@terra.rw', 'Rentals & leasing', 'Nyarugenge', 40],
            ['Patrick Habimana', 'patrick@terra.rw', 'Land & commercial', 'Bugesera', 35],
        ];
        $agents = collect($agentsData)->map(fn ($a, $i) => $mk([
            'name' => $a[0], 'email' => $a[1], 'role' => 'agent', 'phone' => '+250 788 20'.$i.' 0'.$i.'0', 'specialization' => $a[2],
            'location' => $a[3], 'commission_rate' => $a[4], 'license_no' => 'RRA-AG-'.(1040 + $i),
            'bio' => "{$a[0]} has helped hundreds of families find homes in {$a[3]} and specialises in ".strtolower($a[2]).'.',
        ]));

        $partner = $mk(['name' => 'Jean Claude Niyonzima', 'email' => 'partner@terra.rw', 'role' => 'partner', 'auto_publish' => true, 'phone' => '+250 788 300 300',
            'company_name' => 'Ikaze Realty', 'specialization' => 'Residential & land', 'location' => 'Musanze', 'commission_rate' => 100,
            'bio' => 'Ikaze Realty is an independent brokerage serving the Northern Province, operating on the Terra platform.']);
        $partner->subscriptions()->create(['subscription_plan_id' => $pro->id, 'amount' => $pro->price, 'status' => 'active', 'starts_at' => now()->subDays(10), 'ends_at' => now()->addDays(20), 'payment_reference' => 'MP2611150042']);
        $partner->subscriptions()->create(['subscription_plan_id' => $pro->id, 'amount' => $pro->price, 'status' => 'expired', 'starts_at' => now()->subDays(40), 'ends_at' => now()->subDays(10), 'payment_reference' => 'MP2610160031', 'created_at' => now()->subDays(41)]);

        $subs = collect([['Grace Mukamana', 'grace@ikaze.rw'], ['Olivier Nshuti', 'olivier@ikaze.rw']])->map(fn ($s, $i) => $mk([
            'name' => $s[0], 'email' => $s[1], 'role' => 'agent', 'partner_id' => $partner->id, 'company_name' => 'Ikaze Realty',
            'phone' => '+250 788 31'.$i.' 310', 'specialization' => 'Residential', 'location' => 'Musanze', 'commission_rate' => 50,
        ]));

        $partner2 = $mk(['name' => 'Sandrine Keza', 'email' => 'sandrine@urugo.rw', 'role' => 'partner', 'auto_publish' => true, 'phone' => '+250 788 400 400', 'company_name' => 'Urugo Homes', 'location' => 'Rubavu', 'commission_rate' => 100]);
        $partner2->subscriptions()->create(['subscription_plan_id' => $starter->id, 'amount' => $starter->price, 'status' => 'active', 'starts_at' => now()->subDays(5), 'ends_at' => now()->addDays(25), 'payment_reference' => 'BK-778812']);
        $pending = $mk(['name' => 'Fabrice Iradukunda', 'email' => 'fabrice@newpartner.rw', 'role' => 'partner', 'auto_publish' => true, 'phone' => '+250 788 500 500', 'company_name' => 'Nyota Properties', 'status' => 'pending', 'commission_rate' => 100]);
        $pending->subscriptions()->create(['subscription_plan_id' => $starter->id, 'amount' => $starter->price, 'status' => 'pending', 'payment_reference' => 'MP2611240077']);

        // Independent (self-employed) agent on the Solo Agent plan
        $indie = $mk(['name' => 'Bosco Hakizimana', 'email' => 'bosco@independent.rw', 'role' => 'agent', 'is_independent' => true, 'auto_publish' => true,
            'phone' => '+250 788 700 700', 'specialization' => 'Apartments & rentals', 'location' => 'Kicukiro', 'commission_rate' => 100, 'license_no' => 'RRA-AG-2001',
            'bio' => 'Self-employed agent helping young professionals find apartments in Kicukiro.']);
        $indie->subscriptions()->create(['subscription_plan_id' => $solo->id, 'amount' => $solo->price, 'status' => 'active', 'starts_at' => now()->subDays(3), 'ends_at' => now()->addDays(27), 'payment_reference' => 'MP2612010009']);

        $clientNames = ['Claudine Mutoni', 'Kevin Ndayisaba', 'Sarah Johnson', 'Emmanuel Rukundo', 'Alice Umutoni', 'David Kamanzi', 'Ange Isimbi', 'Michael Okafor', 'Yvonne Uwera'];
        $client = $mk(['name' => 'Moses Gatera', 'email' => 'client@terra.rw', 'role' => 'client', 'phone' => '+250 788 600 600', 'commission_rate' => 0]);
        $client->clientProfile()->create(['purpose' => 'buy', 'preferred_type' => 'house', 'preferred_location' => 'Gasabo', 'budget_min' => 80000000, 'budget_max' => 250000000, 'financing' => 'mortgage', 'occupation' => 'Software engineer', 'preferred_contact' => 'whatsapp']);
        $clients = collect($clientNames)->map(function ($n, $i) use ($mk) {
            $u = $mk(['name' => $n, 'email' => strtolower(str_replace(' ', '.', $n)).'@mail.rw', 'role' => 'client', 'phone' => '+250 78'.(1 + $i % 8).' 7'.$i.'0 '.(100 + $i * 7), 'commission_rate' => 0, 'created_at' => now()->subMonths(mt_rand(0, 11))]);
            $u->clientProfile()->create(['purpose' => ['buy', 'rent', 'invest'][$i % 3], 'preferred_type' => Property::TYPES[$i % 6], 'preferred_location' => Property::DISTRICTS[$i % 5], 'budget_max' => [60, 150, 400, 1.2, 0.8][$i % 5] * 1000000]);

            return $u;
        })->prepend($client);

        // ---- CRM owners ----
        $ownerNames = ['Joseph Kayitare', 'Esperance Nyirahabimana', 'Robert Mugisha', 'Immaculée Uwimana', 'Théogène Bizimana', 'Chantal Mukeshimana', 'Innocent Ntwari', 'Béatrice Uwamahoro', 'Samuel Hakizimana', 'Josiane Murekatete', 'Felix Rwigema', 'Annonciata Mukamurenzi'];
        $owners = collect($ownerNames)->map(fn ($n, $i) => PropertyOwner::create([
            'full_name' => $n, 'phone' => '+250 78'.($i % 9).' 55'.$i.' '.(200 + $i * 11), 'alt_phone' => $i % 3 ? null : '+250 72'.$i.' 333 '.(400 + $i),
            'email' => $i % 2 ? strtolower(explode(' ', $n)[1]).'@gmail.com' : null, 'national_id' => '1 19'.(60 + $i).' 8 00'.(1000 + $i * 37).' 0 '.(10 + $i),
            'address' => Property::DISTRICTS[$i % 10].', Rwanda', 'occupation' => ['Businessman', 'Teacher', 'Doctor', 'Retired', 'Diaspora (Belgium)', 'Farmer'][$i % 6],
            'preferred_contact' => ['phone', 'whatsapp', 'email', 'visit'][$i % 4], 'best_time_to_call' => ['Mornings', 'After 17:00', 'Weekends', 'Lunch time'][$i % 4],
            'notes' => ['Wants a quick sale, flexible on price by ~5%.', 'Owns more plots in Bugesera — ask about them.', 'Prefers bank transfer, needs title deed copy back.', 'Lives abroad; brother Jean handles viewings.', 'Very particular about tenant profile.', null][$i % 6],
            'last_contacted_at' => $i % 4 ? now()->subDays(mt_rand(1, 60)) : null, 'created_by' => $admin->id, 'created_at' => now()->subMonths(mt_rand(2, 12)),
        ]));

        // ---- Properties ----
        $catalog = [
            ['Modern 4-bedroom villa with garden in Kibagabaga', 'villa', 'sale', 285000000, 'Gasabo', 'Kibagabaga', 4, 4, 320, 800],
            ['Family house with city view in Kimihurura', 'house', 'sale', 210000000, 'Gasabo', 'Kimihurura', 4, 3, 260, 600],
            ['Furnished 2-bedroom apartment in Kacyiru', 'apartment', 'rent', 950000, 'Gasabo', 'Kacyiru', 2, 2, 110, null],
            ['Luxury penthouse in Nyarutarama', 'apartment', 'sale', 420000000, 'Gasabo', 'Nyarutarama', 3, 3, 240, null],
            ['Cozy 3-bedroom bungalow in Kicukiro', 'house', 'sale', 95000000, 'Kicukiro', 'Gikondo', 3, 2, 160, 450],
            ['Commercial plot on Rebero road', 'land', 'sale', 120000000, 'Kicukiro', 'Rebero', null, null, null, 1200],
            ['Office space 200m² in Kigali Heights area', 'office', 'rent', 3200000, 'Gasabo', 'Kimihurura', null, 2, 200, null],
            ['Retail shop in Nyarugenge CBD', 'commercial', 'rent', 1800000, 'Nyarugenge', 'Nyarugenge', null, 1, 85, null],
            ['Studio apartment near UR Nyarugenge', 'apartment', 'rent', 350000, 'Nyarugenge', 'Nyamirambo', 1, 1, 45, null],
            ['Residential plot 600m² in Bugesera', 'land', 'sale', 18000000, 'Bugesera', 'Nyamata', null, null, null, 600],
            ['5-bedroom villa with pool in Rebero', 'villa', 'sale', 520000000, 'Kicukiro', 'Rebero', 5, 5, 450, 1100],
            ['Townhouse in Gacuriro estate', 'house', 'sale', 175000000, 'Gasabo', 'Gacuriro', 3, 3, 190, 300],
            ['3-bedroom house for rent in Remera', 'house', 'rent', 1200000, 'Gasabo', 'Remera', 3, 2, 170, 400],
            ['Warehouse in Masaka industrial zone', 'commercial', 'sale', 340000000, 'Kicukiro', 'Masaka', null, 2, 1500, 3000],
            ['Lakeside guest house in Rubavu', 'commercial', 'sale', 390000000, 'Rubavu', 'Gisenyi', 8, 8, 600, 1500],
            ['Mountain-view home in Musanze', 'house', 'sale', 85000000, 'Musanze', 'Muhoza', 3, 2, 150, 700],
            ['Farm land 2 hectares near Kinigi', 'land', 'sale', 60000000, 'Musanze', 'Kinigi', null, null, null, 20000],
            ['2-bedroom apartment in Musanze town', 'apartment', 'rent', 400000, 'Musanze', 'Muhoza', 2, 1, 90, null],
            ['Beachfront plot in Rubavu', 'land', 'sale', 75000000, 'Rubavu', 'Rugerero', null, null, null, 900],
            ['Executive villa in Vision City', 'villa', 'sale', 610000000, 'Gasabo', 'Gacuriro', 5, 6, 480, 700],
            ['Student hostel investment in Huye', 'commercial', 'sale', 145000000, 'Huye', 'Ngoma', 18, 9, 520, 800],
            ['Affordable 2-bedroom house in Kanombe', 'house', 'sale', 48000000, 'Kicukiro', 'Kanombe', 2, 1, 90, 300],
            ['Serviced office suite in Kiyovu', 'office', 'rent', 1500000, 'Nyarugenge', 'Kiyovu', null, 1, 80, null],
            ['Newly built duplex in Kibagabaga', 'house', 'sale', 230000000, 'Gasabo', 'Kibagabaga', 4, 4, 280, 500],
        ];
        $properties = collect();
        foreach ($catalog as $i => [$title, $type, $purpose, $price, $district, $sector, $bd, $ba, $area, $plot]) {
            $isPartner = in_array($district, ['Musanze', 'Rubavu']);
            $agent = $isPartner ? ($i % 3 === 0 ? $partner : $subs[$i % 2]) : $agents[$i % 4];
            if ($district === 'Rubavu' && $i % 2) {
                $agent = $partner2;
            }
            $status = $i >= 22 ? 'pending' : 'approved';
            $created = now()->subDays(mt_rand(20, 330));
            $p = Property::create([
                'title' => $title, 'type' => $type, 'purpose' => $purpose, 'price' => $price, 'district' => $district, 'sector' => $sector,
                'address' => 'KG '.mt_rand(1, 700).' St', 'bedrooms' => $bd, 'bathrooms' => $ba, 'area_sqm' => $area, 'plot_sqm' => $plot,
                'year_built' => in_array($type, ['land']) ? null : mt_rand(2008, 2025),
                'description' => "$title. This ".strtolower(label($type))." in $sector, $district offers excellent value".($bd ? " with $bd bedrooms and $ba bathrooms" : '').". Close to schools, shops and main roads, with reliable water and electricity.\n\nThe property has a clean title and is ready for ".($purpose === 'rent' ? 'immediate occupancy' : 'transfer').'. Contact the listing agent to arrange a viewing.',
                'features' => collect(Property::FEATURES)->shuffle()->take(mt_rand(3, 7))->values()->all(),
                'status' => $status, 'is_featured' => in_array($i, [0, 3, 10, 14, 19, 11]),
                'commission_rate' => $purpose === 'rent' ? 10 : ($price > 300000000 ? 4 : 5),
                'owner_id' => $owners[$i % 12]->id, 'agent_id' => $agent->id,
                'partner_id' => $agent->isPartner() ? $agent->id : $agent->partner_id,
                'submitted_by' => $agent->id, 'approved_by' => $status === 'approved' ? $admin->id : null, 'approved_at' => $status === 'approved' ? $created->copy()->addDay() : null,
                'views' => mt_rand(20, 900), 'created_at' => $created,
            ]);
            foreach (range(1, 4) as $n) {
                $p->images()->create(['path' => "https://picsum.photos/seed/terra-$i-$n/1000/700", 'sort' => $n]);
            }
            $p->update(['cover_image' => "https://picsum.photos/seed/terra-$i-1/1000/700"]);
            $properties->push($p);
        }
        $live = $properties->where('status', 'approved')->values();

        // ---- Completed + open transactions spread over the year ----
        $dealProps = $live->filter(fn ($p) => ! in_array($p->id, [$live[0]->id, $live[2]->id, $live[3]->id]))->shuffle()->take(12)->values();
        foreach ($dealProps as $i => $p) {
            $buyer = $clients[$i % $clients->count()];
            $opened = now()->subDays(mt_rand(15, 340));
            $amount = round($p->price * (mt_rand(90, 100) / 100), -4);
            $offer = Offer::create(['property_id' => $p->id, 'client_id' => $buyer->id, 'agent_id' => $p->agent_id, 'amount' => $amount, 'payment_method' => ['cash', 'mortgage'][$i % 2], 'status' => 'accepted', 'created_at' => $opened->copy()->subDays(5)]);
            $t = Transaction::create(['property_id' => $p->id, 'client_id' => $buyer->id, 'agent_id' => $p->agent_id, 'partner_id' => $p->partner_id, 'offer_id' => $offer->id, 'type' => $p->purpose, 'amount' => $amount, 'commission_rate' => $p->commission_rate, 'created_at' => $opened]);
            $t->updates()->create(['status' => 'initiated', 'note' => 'Offer accepted. Deal opened.', 'user_id' => $p->agent_id, 'created_at' => $opened]);

            $final = $i < 9 ? 'completed' : ['documentation', 'payment_pending', 'initiated'][$i - 9];
            $steps = array_slice(['documentation', 'payment_pending', 'completed'], 0, array_search($final, ['initiated', 'documentation', 'payment_pending', 'completed']));
            $d = $opened->copy();
            foreach ($steps as $s) {
                $d->addDays(mt_rand(3, 12));
                $closedAt = min($d->copy(), now());
                Carbon::setTestNow($closedAt);
                $t->advance($s, ['documentation' => 'Sale agreement drafted and signed at notary.', 'payment_pending' => 'Awaiting final payment / bank disbursement.', 'completed' => 'Payment received and title transferred. Congratulations!'][$s], User::find($p->agent_id));
                Carbon::setTestNow();
            }
            Lead::create(['name' => $buyer->name, 'email' => $buyer->email, 'phone' => $buyer->phone, 'source' => ['website', 'inquiry', 'referral', 'social_media'][$i % 4], 'interest' => $p->purpose === 'rent' ? 'rent' : 'buy', 'property_id' => $p->id, 'client_id' => $buyer->id, 'assigned_to' => $p->agent_id, 'partner_id' => $p->partner_id, 'status' => 'won', 'referred_by' => $i === 1 && ! $p->partner_id ? $partner->id : null, 'created_at' => $opened->copy()->subDays(20)]);
        }
        // Mark older commissions as paid / approved
        \App\Models\Commission::where('beneficiary', '!=', 'company')->where('created_at', '<', now()->subDays(60))->update(['status' => 'paid', 'paid_at' => now()->subDays(30)]);
        \App\Models\Commission::where('beneficiary', '!=', 'company')->where('status', 'pending')->where('created_at', '<', now()->subDays(25))->update(['status' => 'approved']);

        // ---- Open offers, viewings, saved, inquiries for the demo client ----
        $open = Property::where('status', 'approved')->orderBy('id')->get();
        $client->savedProperties()->attach($open->take(4)->pluck('id'));
        Appointment::create(['property_id' => $open[0]->id, 'client_id' => $client->id, 'agent_id' => $open[0]->agent_id, 'scheduled_at' => now()->addDays(2)->setTime(10, 0), 'status' => 'confirmed', 'client_notes' => 'Would like to see the garden.', 'agent_notes' => 'I will meet you at the gate.']);
        Appointment::create(['property_id' => $open[1]->id, 'client_id' => $client->id, 'agent_id' => $open[1]->agent_id, 'scheduled_at' => now()->addDays(4)->setTime(15, 30), 'status' => 'pending']);
        Appointment::create(['property_id' => $open[2]->id, 'client_id' => $client->id, 'agent_id' => $open[2]->agent_id, 'scheduled_at' => now()->subDays(6)->setTime(11, 0), 'status' => 'completed']);
        Offer::create(['property_id' => $open[0]->id, 'client_id' => $client->id, 'agent_id' => $open[0]->agent_id, 'amount' => $open[0]->price * 0.92, 'payment_method' => 'mortgage', 'message' => 'Ready to move quickly with bank pre-approval.', 'status' => 'pending']);
        Offer::create(['property_id' => $open[2]->id, 'client_id' => $client->id, 'agent_id' => $open[2]->agent_id, 'amount' => $open[2]->price * 0.85, 'counter_amount' => $open[2]->price * 0.95, 'payment_method' => 'cash', 'status' => 'countered', 'response_note' => 'Owner can go down to 95% of asking.']);
        Inquiry::create(['property_id' => $open[1]->id, 'user_id' => $client->id, 'assigned_to' => $open[1]->agent_id, 'name' => $client->name, 'email' => $client->email, 'phone' => $client->phone, 'subject' => 'Inquiry about '.$open[1]->title, 'message' => 'Is the price negotiable and is there parking for two cars?', 'status' => 'responded', 'response' => 'Yes, parking for 2 cars and the owner is open to reasonable offers.', 'responded_at' => now()->subDays(1)]);

        // Pending offers for agents, more viewings
        foreach ($open->slice(3, 6)->values() as $i => $p) {
            $c = $clients[($i + 2) % $clients->count()];
            Offer::create(['property_id' => $p->id, 'client_id' => $c->id, 'agent_id' => $p->agent_id, 'amount' => round($p->price * 0.9, -4), 'payment_method' => 'cash', 'status' => 'pending', 'message' => 'Serious buyer, can pay within 30 days.']);
            Appointment::create(['property_id' => $p->id, 'client_id' => $c->id, 'agent_id' => $p->agent_id, 'scheduled_at' => now()->addDays($i + 1)->setTime(9 + $i, 0), 'status' => $i % 2 ? 'confirmed' : 'pending']);
        }

        // ---- Leads pipeline ----
        $leadNames = ['Ruth Akimana', 'Thierry Manzi', 'Brian Otieno', 'Nadia Mukandori', 'Paul Kagame Jr', 'Linda Uwimbabazi', 'Hassan Niyonsenga', 'Clarisse Ishimwe', 'Jonas Hirwa', 'Solange Umubyeyi', 'Peter Mwangi', 'Gisele Uwera', 'Arnaud Habineza', 'Joy Mutesi', 'Samuel Byiringiro', 'Esther Ineza', 'Yves Rugamba', 'Marie Claire Ingabire'];
        foreach ($leadNames as $i => $n) {
            $toPartner = $i % 5 === 0;
            $assignee = $toPartner ? ($i % 2 ? $subs[0] : null) : ($i % 6 === 1 ? null : $agents[$i % 4]);
            Lead::create([
                'name' => $n, 'phone' => '+250 78'.($i % 9).' 9'.$i.'0 '.(300 + $i), 'email' => $i % 3 ? strtolower(str_replace(' ', '.', $n)).'@example.com' : null,
                'source' => Lead::SOURCES[$i % 7], 'interest' => ['buy', 'rent', 'sell', 'invest'][$i % 4], 'property_type' => Property::TYPES[$i % 6],
                'preferred_location' => Property::DISTRICTS[$i % 10], 'budget' => [45, 120, 300, 0.9, 1.5, 80][$i % 6] * 1000000,
                'status' => ['new', 'contacted', 'qualified', 'negotiation', 'lost', 'new'][$i % 6], 'priority' => ['high', 'medium', 'low'][$i % 3],
                'next_follow_up' => now()->addDays(mt_rand(-3, 10)), 'assigned_to' => $assignee?->id, 'partner_id' => $toPartner ? $partner->id : null,
                'property_id' => $i % 2 ? $open[$i % $open->count()]->id : null,
                'notes' => 'Called on '.now()->subDays($i)->format('d M').'. '.['Looking for something near a school.', 'Wants to move before January.', 'Comparing with another agency.', 'Needs mortgage advice.'][$i % 4],
                'created_at' => now()->subDays(mt_rand(0, 300)),
            ]);
        }
        // Partner referrals into Terra
        foreach (['Benjamin Tuyishime', 'Odette Nyiraneza', 'Kelly Gakwaya'] as $i => $n) {
            Lead::create(['name' => $n, 'phone' => '+250 789 1'.$i.'1 22'.$i, 'email' => strtolower(explode(' ', $n)[0]).'@ref.rw', 'source' => 'referral', 'interest' => 'buy', 'budget' => (100 + $i * 60) * 1000000, 'preferred_location' => 'Gasabo', 'referred_by' => $partner->id, 'assigned_to' => $i ? $agents[$i]->id : null, 'status' => ['new', 'contacted', 'qualified'][$i], 'priority' => 'high', 'notes' => 'Referred by Ikaze Realty — relocating to Kigali.']);
        }

        // ---- Website inquiries ----
        foreach ([['Hope Uwase', 'Valuation of my house in Kanombe', 'service', 'I want to sell my 3-bedroom house and need a valuation.'], ['Tom Becker', 'Office rental question', 'general', 'Do you manage offices for NGOs? We need 300m² near Kacyiru.'], ['Gloria Mukamana', 'Viewing this weekend?', 'property', 'Can I view the property on Saturday morning?']] as $i => [$n, $s, $t, $m]) {
            Inquiry::create(['name' => $n, 'email' => strtolower(explode(' ', $n)[0]).'@mail.com', 'phone' => '+250 788 77'.$i.' 000', 'subject' => $s, 'type' => $t, 'message' => $m, 'property_id' => $t === 'property' ? $open[5]->id : null, 'assigned_to' => $t === 'property' ? $open[5]->agent_id : null, 'created_at' => now()->subHours(5 + $i * 20)]);
        }

        // ---- Expenses ----
        foreach (range(0, 11) as $m) {
            $date = now()->subMonths($m)->startOfMonth()->addDays(4);
            Expense::create(['title' => 'Office rent — '.$date->format('M Y'), 'category' => 'rent', 'amount' => 1500000, 'spent_on' => $date, 'recorded_by' => $admin->id]);
            Expense::create(['title' => 'Facebook & Instagram ads', 'category' => 'marketing', 'amount' => mt_rand(3, 8) * 100000, 'spent_on' => $date->copy()->addDays(8), 'recorded_by' => $admin->id]);
            if ($m % 3 === 0) {
                Expense::create(['title' => 'Field transport & fuel', 'category' => 'transport', 'amount' => mt_rand(2, 5) * 100000, 'spent_on' => $date->copy()->addDays(15), 'recorded_by' => $admin->id]);
            }
        }
        Expense::create(['title' => 'Hosting & software licences', 'category' => 'software', 'amount' => 450000, 'spent_on' => now()->subDays(12), 'recorded_by' => $admin->id]);

        $this->call(PlatformModulesSeeder::class);
    }
}
