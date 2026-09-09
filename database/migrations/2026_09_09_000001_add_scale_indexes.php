<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §6.1 — composite indexes matching the real query patterns.
 *
 * Every index is added through addIndex() so re-running on a database where an
 * index already exists is a no-op instead of a fatal duplicate-key error.
 *
 * Production note: on large tables run this through pt-online-schema-change or
 * gh-ost — a plain ALTER TABLE locks the table for the whole build.
 */
return new class extends Migration
{
    /**
     * @var array<string, array<string, array<int, string>>>
     */
    private array $indexes = [
        'contests' => [
            // WHERE status = ? ORDER BY published_at DESC — the listing hot path.
            'contests_status_published_idx' => ['status', 'published_at'],
            'contests_status_deadline_idx' => ['status', 'deadline'],
            'contests_status_cat_pub_idx' => ['status', 'category_id', 'published_at'],
            'contests_status_country_pub_idx' => ['status', 'country_id', 'published_at'],
            'contests_status_fee_idx' => ['status', 'entry_fee'],
        ],
        'link_view_logs' => [
            // Daily limit check for logged-in users and for guests by IP.
            'lvl_user_date_idx' => ['user_id', 'viewed_on'],
            'lvl_ip_date_idx' => ['ip_address', 'viewed_on'],
        ],
        'user_subscriptions' => [
            'us_user_status_ends_idx' => ['user_id', 'status', 'ends_at'],
        ],
        'contest_view_logs' => [
            'cvl_contest_created_idx' => ['contest_id', 'created_at'],
            'cvl_created_idx' => ['created_at'],
        ],
        'api_logs' => [
            'api_logs_created_idx' => ['created_at'],
            'api_logs_path_created_idx' => ['path', 'created_at'],
        ],
        'payments' => [
            'payments_user_status_idx' => ['user_id', 'status'],
        ],
    ];

    public function up(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
                foreach ($indexes as $name => $columns) {
                    if (! Schema::hasIndex($table, $name)) {
                        $blueprint->index($columns, $name);
                    }
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->indexes as $table => $indexes) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table, $indexes) {
                foreach (array_keys($indexes) as $name) {
                    if (Schema::hasIndex($table, $name)) {
                        $blueprint->dropIndex($name);
                    }
                }
            });
        }
    }
};
