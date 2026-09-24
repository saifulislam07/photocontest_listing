<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets editors choose which contests lead the homepage. Until now "featured"
 * simply meant "most recently published".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            $table->boolean('is_featured')->default(false)->after('status');
            $table->index(['status', 'is_featured', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_featured', 'published_at']);
            $table->dropColumn('is_featured');
        });
    }
};
