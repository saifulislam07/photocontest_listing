<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            // Which importer created the row; null for contests added by hand.
            $table->string('source', 50)->nullable()->after('source_url')->index();
            // The importer checks first, but the index is what guarantees a
            // listing is never imported twice.
            $table->unique('source_url');
        });

        Schema::create('contest_import_runs', function (Blueprint $table) {
            $table->id();
            $table->string('source', 50)->index();
            $table->enum('status', ['running', 'completed', 'failed', 'blocked', 'skipped'])->default('running');
            $table->unsignedInteger('found')->default(0);
            $table->unsignedInteger('created')->default(0);
            $table->unsignedInteger('duplicates')->default(0);
            $table->unsignedInteger('skipped')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contest_import_runs');

        Schema::table('contests', function (Blueprint $table) {
            $table->dropUnique(['source_url']);
            $table->dropIndex(['source']);
            $table->dropColumn('source');
        });
    }
};
