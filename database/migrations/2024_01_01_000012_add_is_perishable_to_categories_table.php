<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            // Determines the return-window rule for BR-03: live plants
            // (perishable) get a short window, accessories (pots, tools,
            // soil) follow the standard window. Defaults true since most
            // of the initial catalog is live plants.
            $table->boolean('is_perishable')->default(true)->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('is_perishable');
        });
    }
};
