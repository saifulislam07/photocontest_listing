<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lets editors choose which contests rotate in the homepage hero slider,
 * separately from "featured" (the row of editor's picks under it).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            $table->boolean('is_slider')->default(false)->after('is_featured');
            $table->index(['status', 'is_slider', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::table('contests', function (Blueprint $table) {
            $table->dropIndex(['status', 'is_slider', 'published_at']);
            $table->dropColumn('is_slider');
        });
    }
};
