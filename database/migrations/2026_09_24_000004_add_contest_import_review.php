<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            // Why the importer held this contest back instead of publishing it.
            $table->text('import_notes')->nullable()->after('source');
            // When the importer last wrote the row. updated_at later than this
            // means an editor has changed it, and the importer keeps its hands off.
            $table->timestamp('import_synced_at')->nullable()->after('import_notes');
        });

        Schema::table('contest_import_runs', function (Blueprint $table) {
            $table->unsignedInteger('published')->default(0)->after('created');
            $table->unsignedInteger('held')->default(0)->after('published');
            $table->unsignedInteger('refreshed')->default(0)->after('held');
        });

        // Contests imported before this migration that nobody has edited yet
        // may be rechecked (and published) by the next run.
        DB::table('contests')
            ->whereNotNull('source')
            ->whereColumn('updated_at', 'created_at')
            ->update(['import_synced_at' => DB::raw('updated_at')]);
    }

    public function down(): void
    {
        Schema::table('contest_import_runs', function (Blueprint $table) {
            $table->dropColumn(['published', 'held', 'refreshed']);
        });

        Schema::table('contests', function (Blueprint $table) {
            $table->dropColumn(['import_notes', 'import_synced_at']);
        });
    }
};
