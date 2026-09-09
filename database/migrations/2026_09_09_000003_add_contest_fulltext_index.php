<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §1.3 (1) — search ran `WHERE title LIKE '%term%'`, which no B-tree index
 * can serve, so every search was a full table scan.
 *
 * A FULLTEXT index is the cheap interim answer: it is native MySQL, needs no
 * new infrastructure, and turns the scan into an index lookup. Meilisearch
 * (plan §8.1) replaces this in Phase 3 for typo tolerance and facets — this
 * index can simply be dropped then.
 */
return new class extends Migration
{
    private const INDEX = 'contests_fulltext_idx';

    public function up(): void
    {
        if (! Schema::hasTable('contests') || Schema::hasIndex('contests', self::INDEX)) {
            return;
        }

        // FULLTEXT is MySQL/MariaDB only; other drivers (sqlite in tests) fall
        // back to the LIKE path in the controller.
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement('ALTER TABLE `contests` ADD FULLTEXT `'.self::INDEX.'` (`title`, `organizer`, `prize`)');
    }

    public function down(): void
    {
        if (Schema::hasTable('contests') && Schema::hasIndex('contests', self::INDEX)) {
            DB::statement('ALTER TABLE `contests` DROP INDEX `'.self::INDEX.'`');
        }
    }
};
