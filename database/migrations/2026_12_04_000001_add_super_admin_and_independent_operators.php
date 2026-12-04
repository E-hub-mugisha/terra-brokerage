<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Super admin + independent operators.
 *
 *  - users.is_super_admin : the admin who controls everything (admins, plans, settings, impersonation).
 *  - users.is_independent : an agent who runs their own business on a subscription (not Terra staff, no partner).
 *  - users.auto_publish   : partner / independent agent listings go live without Terra approval.
 *  - subscription_plans.audience : which operators a plan is sold to.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_super_admin')->default(false)->after('role');
            $table->boolean('is_independent')->default(false)->after('is_super_admin');
            $table->boolean('auto_publish')->default(false)->after('is_independent');
        });

        Schema::table('subscription_plans', function (Blueprint $table) {
            $table->enum('audience', ['partner', 'agent', 'both'])->default('partner')->after('slug');
        });

        // Promote the earliest admin to super admin so the platform always has one.
        $firstAdmin = DB::table('users')->where('role', 'admin')->orderBy('id')->value('id');
        if ($firstAdmin) {
            DB::table('users')->where('id', $firstAdmin)->update(['is_super_admin' => true]);
        }
        // Existing partners already run their own brokerages: let them publish directly.
        DB::table('users')->where('role', 'partner')->update(['auto_publish' => true]);
    }

    public function down(): void
    {
        Schema::table('subscription_plans', fn (Blueprint $table) => $table->dropColumn('audience'));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['is_super_admin', 'is_independent', 'auto_publish']));
    }
};
