<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The dashboard groups sends per day, so the send attempt time
     * (created_at) needs to be indexable on its own.
     */
    public function up(): void
    {
        Schema::table('campaign_sends', function (Blueprint $table) {
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('campaign_sends', function (Blueprint $table) {
            $table->dropIndex('campaign_sends_created_at_index');
        });
    }
};
