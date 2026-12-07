<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** CRM owners can have a photo (stored on the public disk under owners/). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('property_owners', function (Blueprint $table) {
            $table->string('photo')->nullable()->after('full_name');
        });
    }

    public function down(): void
    {
        Schema::table('property_owners', fn (Blueprint $table) => $table->dropColumn('photo'));
    }
};
