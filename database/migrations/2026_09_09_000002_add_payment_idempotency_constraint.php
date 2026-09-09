<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plan §1.3 (9) — payments.transaction_id was only indexed, not unique, so a
 * gateway webhook delivered twice created two payment rows and credited the
 * subscription twice.
 *
 * The unique key is (gateway, transaction_id): two different gateways may
 * legitimately hand out the same reference. transaction_id stays nullable
 * because manual payments have none, and MySQL does not treat NULLs as equal,
 * so any number of manual rows still fit.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('payments')) {
            return;
        }

        $this->assertNoDuplicates();

        if (! Schema::hasIndex('payments', 'payments_gateway_txn_unique')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->unique(['gateway', 'transaction_id'], 'payments_gateway_txn_unique');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasIndex('payments', 'payments_gateway_txn_unique')) {
            Schema::table('payments', function (Blueprint $table) {
                $table->dropUnique('payments_gateway_txn_unique');
            });
        }
    }

    /**
     * Fail loudly rather than let MySQL abort halfway: the operator has to
     * decide which duplicate is the real payment before this can be enforced.
     */
    private function assertNoDuplicates(): void
    {
        $duplicates = DB::table('payments')
            ->select('gateway', 'transaction_id', DB::raw('COUNT(*) as total'))
            ->whereNotNull('transaction_id')
            ->groupBy('gateway', 'transaction_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        if ($duplicates->isNotEmpty()) {
            $sample = $duplicates->take(5)
                ->map(fn ($row) => "{$row->gateway}:{$row->transaction_id} ({$row->total}x)")
                ->implode(', ');

            throw new RuntimeException(
                "Cannot add payments_gateway_txn_unique: {$duplicates->count()} duplicate (gateway, transaction_id) pair(s) exist. "
                ."Resolve them first, e.g. {$sample}."
            );
        }
    }
};
