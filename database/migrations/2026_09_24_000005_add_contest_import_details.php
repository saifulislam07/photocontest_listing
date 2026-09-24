<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            // When the contest's own page on the source was last read; null
            // means only the list card has been imported so far.
            $table->timestamp('import_detail_at')->nullable()->after('import_synced_at');
        });

        Schema::table('contest_import_runs', function (Blueprint $table) {
            $table->unsignedInteger('details_fetched')->default(0)->after('refreshed');
            // Left for the next run because this run's request budget ran out.
            $table->unsignedInteger('deferred')->default(0)->after('details_fetched');
        });
    }

    public function down(): void
    {
        Schema::table('contest_import_runs', function (Blueprint $table) {
            $table->dropColumn(['details_fetched', 'deferred']);
        });

        Schema::table('contests', function (Blueprint $table) {
            $table->dropColumn('import_detail_at');
        });
    }
};
