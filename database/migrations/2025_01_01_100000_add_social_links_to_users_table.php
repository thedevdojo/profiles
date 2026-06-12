<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'social_links')) {
            Schema::table('users', function (Blueprint $table) {
                $table->json('social_links')->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('users', 'social_links')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('social_links');
            });
        }
    }
};
