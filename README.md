# Terra Brokerage Platform

Laravel 12 · Blade · Bootstrap 5 · Breeze (auth) · MySQL · Chart.js

## Setup

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate   # then set DB_* (MySQL, database: terra_brokerage)
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve        # http://127.0.0.1:8000
```

Demo accounts (password `password`): `admin@terra.rw`, `agent@terra.rw`, `partner@terra.rw`, `client@terra.rw`
(also `grace@ikaze.rw` – a partner's subcontractor, `fabrice@newpartner.rw` – partner awaiting activation).

Tests use a separate database `terra_brokerage_test`: `php artisan test`.

## The five areas

| Area | URL | Who |
|---|---|---|
| Public website | `/` | Homepage, listings + search, property detail, services, agent directory, partner program, contact |
| Client Portal | `/client` | Buyer profile (budget, area, type, financing), saved properties, inquiries, viewings, offers, transaction tracking |
| Agents Room | `/agent` | Dashboard, properties, clients, leads, appointments, offers, transactions, commissions, performance |
| Independent Partners Room | `/partner` | Subscription, property submission, subcontractors, client referrals, lead tracking, viewings/offers, transactions, partnership commissions, performance |
| Admin Dashboard | `/admin` | Users, property approvals, all properties, **CRM of owners**, lead assignment (manual + auto), inquiries, transactions, finance, partner subscriptions & plans, reports (+CSV), settings |

## Key workflows

- **Listing approval** – agents/partners submit (or edit) a listing → `pending` → admin approves/rejects with reason → live.
- **CRM** – every listing form captures the owner (phone, ID, preferred contact, best time, notes). Owners are matched by phone so one owner sees all their listings. Admin can log contacts.
- **Deal flow** – client books viewing / makes offer → agent accepts, counters or rejects → accepting opens a transaction → stages *initiated → documentation → payment → completed* (client follows a live stepper) → on completion the listing is marked sold/rented and commissions are generated.
- **Leads** – every inquiry/viewing/offer feeds the CRM pipeline; admin assigns Terra leads (round-robin auto-assign by workload); partner leads stay in the partner's workspace.
- **Partners** – sign up with a plan → admin confirms payment → room unlocks. Plan limits listings and subcontractors.

## Commission rules (`app/Models/Transaction.php::generateCommissions`)

Pool = deal amount × listing commission %.

- **In-house deal:** agent earns their `commission_rate`% of the pool, Terra keeps the rest.
- **Partner deal:** Terra keeps the plan's platform fee %, partner gets the remainder; a subcontractor who closed it earns their % of the partner's share.
- **Referral:** if a partner referred the client, the referral % (settings) is paid out of Terra's share.

Finance flow: commission `pending → approved → paid` (Admin › Financial management).
"# terra-brokerage" 
