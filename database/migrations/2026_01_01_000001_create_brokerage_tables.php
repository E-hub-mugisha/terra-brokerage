<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('national_id')->nullable();
            $table->string('occupation')->nullable();
            $table->string('address')->nullable();
            $table->enum('purpose', ['buy', 'rent', 'invest'])->default('buy');
            $table->string('preferred_type')->nullable();
            $table->string('preferred_location')->nullable();
            $table->decimal('budget_min', 15, 2)->nullable();
            $table->decimal('budget_max', 15, 2)->nullable();
            $table->enum('financing', ['cash', 'mortgage', 'undecided'])->default('undecided');
            $table->string('preferred_contact')->default('phone');
            $table->timestamps();
        });

        Schema::create('subscription_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->decimal('price', 12, 2);
            $table->unsignedInteger('duration_days')->default(30);
            $table->unsignedInteger('max_listings')->default(10);
            $table->unsignedInteger('max_subcontractors')->default(2);
            $table->decimal('platform_fee', 5, 2)->default(20)->comment('Percent of commission Terra keeps');
            $table->text('features')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_plan_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->date('starts_at')->nullable();
            $table->date('ends_at')->nullable();
            $table->enum('status', ['pending', 'active', 'expired', 'cancelled'])->default('pending');
            $table->string('payment_reference')->nullable();
            $table->timestamps();
        });

        // CRM: every property owner with full contact details
        Schema::create('property_owners', function (Blueprint $table) {
            $table->id();
            $table->string('full_name');
            $table->string('phone');
            $table->string('alt_phone')->nullable();
            $table->string('email')->nullable();
            $table->string('national_id')->nullable();
            $table->string('address')->nullable();
            $table->string('occupation')->nullable();
            $table->enum('preferred_contact', ['phone', 'whatsapp', 'email', 'visit'])->default('phone');
            $table->string('best_time_to_call')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_account')->nullable();
            $table->text('notes')->nullable();
            $table->date('last_contacted_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');
            $table->enum('type', ['house', 'apartment', 'villa', 'land', 'commercial', 'office']);
            $table->enum('purpose', ['sale', 'rent']);
            $table->decimal('price', 15, 2);
            $table->string('district');
            $table->string('sector')->nullable();
            $table->string('address')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedInteger('area_sqm')->nullable();
            $table->unsignedInteger('plot_sqm')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->json('features')->nullable();
            $table->string('cover_image')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'sold', 'rented', 'draft'])->default('pending')->index();
            $table->boolean('is_featured')->default(false);
            $table->decimal('commission_rate', 5, 2)->default(5);
            $table->foreignId('owner_id')->nullable()->constrained('property_owners')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->unsignedInteger('views')->default(0);
            $table->timestamps();
        });

        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->unsignedSmallInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('saved_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'property_id']);
        });

        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('type', ['property', 'service', 'general'])->default('property');
            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->text('response')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->enum('status', ['new', 'responded', 'closed'])->default('new');
            $table->timestamps();
        });

        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->nullable();
            $table->string('phone');
            $table->enum('source', ['website', 'inquiry', 'referral', 'walk_in', 'social_media', 'phone_call', 'partner'])->default('website');
            $table->enum('interest', ['buy', 'rent', 'sell', 'invest'])->default('buy');
            $table->string('property_type')->nullable();
            $table->string('preferred_location')->nullable();
            $table->decimal('budget', 15, 2)->nullable();
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->comment('Partner workspace owning this lead')->constrained('users')->nullOnDelete();
            $table->foreignId('referred_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['new', 'contacted', 'qualified', 'negotiation', 'won', 'lost'])->default('new')->index();
            $table->enum('priority', ['low', 'medium', 'high'])->default('medium');
            $table->date('next_follow_up')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('appointments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->enum('status', ['pending', 'confirmed', 'completed', 'cancelled'])->default('pending');
            $table->text('client_notes')->nullable();
            $table->text('agent_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('offers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->decimal('amount', 15, 2);
            $table->decimal('counter_amount', 15, 2)->nullable();
            $table->enum('payment_method', ['cash', 'mortgage', 'installments'])->default('cash');
            $table->text('message')->nullable();
            $table->text('response_note')->nullable();
            $table->enum('status', ['pending', 'countered', 'accepted', 'rejected', 'withdrawn'])->default('pending');
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference')->unique();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('offer_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('type', ['sale', 'rent']);
            $table->decimal('amount', 15, 2);
            $table->decimal('commission_rate', 5, 2)->default(5);
            $table->decimal('commission_amount', 15, 2)->default(0);
            $table->enum('status', ['initiated', 'documentation', 'payment_pending', 'completed', 'cancelled'])->default('initiated')->index();
            $table->text('notes')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('transaction_updates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status');
            $table->text('note')->nullable();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('transaction_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->comment('null = Terra company share')->constrained()->nullOnDelete();
            $table->enum('beneficiary', ['agent', 'partner', 'referral', 'company']);
            $table->decimal('rate', 5, 2);
            $table->decimal('amount', 15, 2);
            $table->enum('status', ['pending', 'approved', 'paid'])->default('pending');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->enum('category', ['marketing', 'salaries', 'rent', 'utilities', 'transport', 'software', 'other']);
            $table->decimal('amount', 15, 2);
            $table->date('spent_on');
            $table->text('notes')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['settings', 'expenses', 'commissions', 'transaction_updates', 'transactions', 'offers', 'appointments',
            'leads', 'inquiries', 'saved_properties', 'property_images', 'properties', 'property_owners',
            'subscriptions', 'subscription_plans', 'client_profiles'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
