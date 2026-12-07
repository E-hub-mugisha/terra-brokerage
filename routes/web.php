<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Agent;
use App\Http\Controllers\Client;
use App\Http\Controllers\Partner;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Shared;
use App\Http\Controllers\Shared\TransactionUpdateController;
use App\Http\Controllers\Site;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Public website
|--------------------------------------------------------------------------
*/
Route::get('/', [Site\HomeController::class, 'index'])->name('home');
Route::get('/properties', [Site\PropertyController::class, 'index'])->name('properties.index');
Route::get('/properties/{property:slug}', [Site\PropertyController::class, 'show'])->name('properties.show');
Route::post('/properties/{property}/inquire', [Site\PropertyController::class, 'inquire'])->name('properties.inquire');
Route::get('/services', [Site\HomeController::class, 'services'])->name('services');
Route::get('/partners-program', [Site\HomeController::class, 'partnersProgram'])->name('partners-program');
Route::get('/agents', [Site\AgentController::class, 'index'])->name('agents.index');
Route::get('/agents/{agent}', [Site\AgentController::class, 'show'])->name('agents.show');
Route::get('/contact', [Site\HomeController::class, 'contact'])->name('contact');
Route::post('/contact', [Site\HomeController::class, 'sendContact'])->name('contact.send');
Route::get('/valuation', [Site\ValuationController::class, 'create'])->name('valuation.create');
Route::post('/valuation', [Site\ValuationController::class, 'store'])->middleware('throttle:6,1')->name('valuation.store');
Route::get('/compare', [Site\CompareController::class, 'index'])->name('compare.index');
Route::post('/compare/{property}', [Site\CompareController::class, 'toggle'])->name('compare.toggle');
Route::delete('/compare', [Site\CompareController::class, 'clear'])->name('compare.clear');

/*
|--------------------------------------------------------------------------
| Shared authenticated routes
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->dashboardRoute()))->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('/transactions/{transaction}/advance', TransactionUpdateController::class)
        ->middleware('role:admin,agent,partner')->name('transactions.advance');

    // Notification centre
    Route::get('/notifications', [Shared\NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{id}', [Shared\NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifications/read-all', [Shared\NotificationController::class, 'readAll'])->name('notifications.read-all');

    // Messaging (clients, agents, partners)
    Route::middleware('role:client,agent,partner')->group(function () {
        Route::get('/messages', [Shared\MessageController::class, 'index'])->name('messages.index');
        Route::post('/messages/start', [Shared\MessageController::class, 'start'])->name('messages.start');
        Route::get('/messages/{conversation}', [Shared\MessageController::class, 'index'])->name('messages.show');
        Route::post('/messages/{conversation}', [Shared\MessageController::class, 'send'])->middleware('throttle:30,1')->name('messages.send');
    });

    // Listing photos
    Route::delete('/properties/{property}/images/{image}', [Shared\PropertyImageController::class, 'destroy'])
        ->middleware('role:admin,agent,partner')->name('properties.images.destroy');

    // Deal-room documents
    Route::post('/transactions/{transaction}/documents', [Shared\TransactionDocumentController::class, 'store'])->name('transactions.documents.store');
    Route::get('/transactions/{transaction}/documents/{document}', [Shared\TransactionDocumentController::class, 'download'])->name('transactions.documents.download');
    Route::delete('/transactions/{transaction}/documents/{document}', [Shared\TransactionDocumentController::class, 'destroy'])->name('transactions.documents.destroy');

    // CRM pipeline (agents, partners, admin)
    Route::middleware('role:admin,agent,partner')->prefix('crm')->name('crm.')->group(function () {
        Route::get('/pipeline', [Shared\CrmController::class, 'board'])->name('board');
        Route::get('/leads/{lead}', [Shared\CrmController::class, 'show'])->name('leads.show');
        Route::post('/leads/{lead}/activities', [Shared\CrmController::class, 'storeActivity'])->name('leads.activities.store');
        Route::patch('/leads/{lead}/status', [Shared\CrmController::class, 'move'])->name('leads.move');
    });

    // Super admin "sign in as": switch back to the super admin account
    Route::post('/impersonate/leave', [Admin\ImpersonationController::class, 'stop'])->name('impersonate.leave');

    // ⌘K global search
    Route::get('/search', Shared\SearchController::class)->middleware('throttle:60,1')->name('search');
});

/*
|--------------------------------------------------------------------------
| 2. Client portal
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:client'])->prefix('client')->name('client.')->group(function () {
    Route::get('/', [Client\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [Client\ProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [Client\ProfileController::class, 'update'])->name('profile.update');
    Route::get('/saved', [Client\SavedPropertyController::class, 'index'])->name('saved');
    Route::post('/saved/{property}', [Client\SavedPropertyController::class, 'toggle'])->name('saved.toggle');
    Route::get('/inquiries', [Client\InquiryController::class, 'index'])->name('inquiries');
    Route::get('/appointments', [Client\AppointmentController::class, 'index'])->name('appointments');
    Route::post('/appointments/{property}', [Client\AppointmentController::class, 'store'])->name('appointments.store');
    Route::patch('/appointments/{appointment}/cancel', [Client\AppointmentController::class, 'cancel'])->name('appointments.cancel');
    Route::get('/offers', [Client\OfferController::class, 'index'])->name('offers');
    Route::post('/offers/{property}', [Client\OfferController::class, 'store'])->name('offers.store');
    Route::patch('/offers/{offer}/withdraw', [Client\OfferController::class, 'withdraw'])->name('offers.withdraw');
    Route::patch('/offers/{offer}/accept-counter', [Client\OfferController::class, 'acceptCounter'])->name('offers.accept-counter');
    Route::get('/transactions', [Client\TransactionController::class, 'index'])->name('transactions');
    Route::get('/transactions/{transaction}', [Client\TransactionController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{transaction}/review', [Client\ReviewController::class, 'store'])->name('transactions.review');
    Route::get('/searches', [Client\SavedSearchController::class, 'index'])->name('searches');
    Route::post('/searches', [Client\SavedSearchController::class, 'store'])->name('searches.store');
    Route::get('/searches/{search}', [Client\SavedSearchController::class, 'open'])->name('searches.open');
    Route::delete('/searches/{search}', [Client\SavedSearchController::class, 'destroy'])->name('searches.destroy');
});

/*
|--------------------------------------------------------------------------
| 3. Agents room
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:agent'])->prefix('agent')->name('agent.')->group(function () {
    Route::get('/', [Agent\DashboardController::class, 'index'])->name('dashboard');
    // Independent agents only (controller 404s for staff agents & subcontractors)
    Route::get('/subscription', [Shared\SubscriptionController::class, 'index'])->name('subscription');
    Route::post('/subscription', [Shared\SubscriptionController::class, 'store'])->name('subscription.store');
    Route::resource('properties', Agent\PropertyController::class)->except('show');
    Route::get('/clients', [Agent\ClientController::class, 'index'])->name('clients.index');
    Route::get('/clients/{client}', [Agent\ClientController::class, 'show'])->name('clients.show');
    Route::resource('leads', Agent\LeadController::class)->except(['show', 'destroy']);
    Route::get('/appointments', [Agent\AppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}', [Agent\AppointmentController::class, 'update'])->name('appointments.update');
    Route::get('/offers', [Agent\OfferController::class, 'index'])->name('offers.index');
    Route::patch('/offers/{offer}', [Agent\OfferController::class, 'respond'])->name('offers.respond');
    Route::get('/transactions', [Agent\TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [Agent\TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [Agent\TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/commissions', [Agent\CommissionController::class, 'index'])->name('commissions');
    Route::get('/performance', [Agent\PerformanceController::class, 'index'])->name('performance');
});

/*
|--------------------------------------------------------------------------
| 4. Independent partners room
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:partner'])->prefix('partner')->name('partner.')->group(function () {
    Route::get('/', [Partner\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/subscription', [Shared\SubscriptionController::class, 'index'])->name('subscription');
    Route::post('/subscription', [Shared\SubscriptionController::class, 'store'])->name('subscription.store');
    Route::resource('properties', Partner\PropertyController::class)->except('show');
    Route::resource('subcontractors', Partner\SubcontractorController::class)->except(['show', 'destroy']);
    Route::patch('/subcontractors/{subcontractor}/toggle', [Partner\SubcontractorController::class, 'toggle'])->name('subcontractors.toggle');
    Route::get('/referrals', [Partner\ReferralController::class, 'index'])->name('referrals.index');
    Route::post('/referrals', [Partner\ReferralController::class, 'store'])->name('referrals.store');
    Route::resource('leads', Partner\LeadController::class)->except(['show', 'destroy']);
    // Viewings & offers on listings the partner handles personally (reuse agent workflow)
    Route::get('/appointments', [Agent\AppointmentController::class, 'index'])->name('appointments.index');
    Route::patch('/appointments/{appointment}', [Agent\AppointmentController::class, 'update'])->name('appointments.update');
    Route::get('/offers', [Agent\OfferController::class, 'index'])->name('offers.index');
    Route::patch('/offers/{offer}', [Agent\OfferController::class, 'respond'])->name('offers.respond');
    Route::get('/transactions', [Partner\TransactionController::class, 'index'])->name('transactions.index');
    Route::post('/transactions', [Partner\TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [Partner\TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/commissions', [Partner\CommissionController::class, 'index'])->name('commissions');
    Route::get('/performance', [Partner\PerformanceController::class, 'index'])->name('performance');
});

/*
|--------------------------------------------------------------------------
| 5. Admin dashboard
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::resource('users', Admin\UserController::class)->except('show');
    Route::patch('/users/{user}/status', [Admin\UserController::class, 'status'])->name('users.status');
    Route::resource('partners', Admin\PartnerController::class);
    Route::get('/properties', [Admin\PropertyController::class, 'index'])->name('properties.index');
    Route::get('/properties/create', [Admin\PropertyController::class, 'create'])->name('properties.create');
    Route::post('/properties', [Admin\PropertyController::class, 'store'])->name('properties.store');
    Route::get('/properties/{property}', [Admin\PropertyController::class, 'show'])->name('properties.show');
    Route::get('/properties/{property}/edit', [Admin\PropertyController::class, 'edit'])->name('properties.edit');
    Route::put('/properties/{property}', [Admin\PropertyController::class, 'update'])->name('properties.update');
    Route::delete('/properties/{property}', [Admin\PropertyController::class, 'destroy'])->name('properties.destroy');
    Route::get('/approvals', [Admin\PropertyController::class, 'approvals'])->name('approvals');
    Route::patch('/properties/{property}/approve', [Admin\PropertyController::class, 'approve'])->name('properties.approve');
    Route::patch('/properties/{property}/reject', [Admin\PropertyController::class, 'reject'])->name('properties.reject');
    Route::patch('/properties/{property}/feature', [Admin\PropertyController::class, 'feature'])->name('properties.feature');
    Route::resource('owners', Admin\OwnerController::class);
    Route::patch('/owners/{owner}/contacted', [Admin\OwnerController::class, 'contacted'])->name('owners.contacted');
    Route::get('/leads', [Admin\LeadController::class, 'index'])->name('leads.index');
    Route::post('/leads', [Admin\LeadController::class, 'store'])->name('leads.store');
    Route::patch('/leads/{lead}/assign', [Admin\LeadController::class, 'assign'])->name('leads.assign');
    Route::post('/leads/auto-assign', [Admin\LeadController::class, 'autoAssign'])->name('leads.auto-assign');
    Route::get('/inquiries', [Admin\InquiryController::class, 'index'])->name('inquiries.index');
    Route::patch('/inquiries/{inquiry}', [Admin\InquiryController::class, 'update'])->name('inquiries.update');
    Route::post('/inquiries/{inquiry}/lead', [Admin\InquiryController::class, 'convert'])->name('inquiries.convert');
    Route::get('/transactions', [Admin\TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/create', [Admin\TransactionController::class, 'create'])->name('transactions.create');
    Route::post('/transactions', [Admin\TransactionController::class, 'store'])->name('transactions.store');
    Route::get('/transactions/{transaction}', [Admin\TransactionController::class, 'show'])->name('transactions.show');
    Route::get('/finance', [Admin\FinanceController::class, 'index'])->name('finance');
    Route::patch('/commissions/{commission}', [Admin\FinanceController::class, 'updateCommission'])->name('commissions.update');
    Route::post('/expenses', [Admin\FinanceController::class, 'storeExpense'])->name('expenses.store');
    Route::delete('/expenses/{expense}', [Admin\FinanceController::class, 'destroyExpense'])->name('expenses.destroy');
    Route::resource('subscriptions', Admin\SubscriptionController::class)->except(['show', 'destroy']);
    Route::patch('/subscriptions/{subscription}/status', [Admin\SubscriptionController::class, 'status'])->name('subscriptions.status');
    Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export/{type}', [Admin\ReportController::class, 'export'])->name('reports.export');

    // Super admin only: plans, settings, deleting subscription records, signing in as users
    Route::middleware('super_admin')->group(function () {
        Route::resource('plans', Admin\SubscriptionPlanController::class)->except('show');
        Route::delete('/subscriptions/{subscription}', [Admin\SubscriptionController::class, 'destroy'])->name('subscriptions.destroy');
        Route::post('/users/{user}/impersonate', [Admin\ImpersonationController::class, 'start'])->name('users.impersonate');
        Route::get('/settings', [Admin\SettingController::class, 'index'])->name('settings');
        Route::put('/settings', [Admin\SettingController::class, 'update'])->name('settings.update');

        // Database: backups + run NEW migrations from the browser (no fresh/refresh/rollback exposed)
        Route::get('/database', [Admin\DatabaseController::class, 'index'])->name('database');
        Route::post('/database/preview', [Admin\DatabaseController::class, 'preview'])->name('database.preview');
        Route::post('/database/migrate', [Admin\DatabaseController::class, 'migrate'])->middleware('throttle:5,1')->name('database.migrate');
        Route::post('/database/record', [Admin\DatabaseController::class, 'record'])->middleware('throttle:5,1')->name('database.record');
        Route::post('/database/backups', [Admin\DatabaseController::class, 'backup'])->middleware('throttle:5,1')->name('database.backup');
        Route::get('/database/backups/{file}', [Admin\DatabaseController::class, 'download'])->name('database.download');
    });
});

require __DIR__.'/auth.php';
