<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('scraped_logs');

        if (Schema::hasTable('contests')) {
            Schema::table('contests', function (Blueprint $table) {
                if (Schema::hasColumn('contests', 'contest_source_id')) {
                    $table->dropConstrainedForeignId('contest_source_id');
                }

                if (Schema::hasColumn('contests', 'source_hash')) {
                    $table->dropUnique(['source_hash']);
                    $table->dropColumn('source_hash');
                }
            });
        }

        Schema::dropIfExists('contest_sources');
    }

    public function down(): void
    {
        //
    }
};
