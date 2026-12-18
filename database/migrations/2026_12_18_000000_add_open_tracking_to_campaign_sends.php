<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaign_sends', function (Blueprint $table) {
            $table->string('open_token', 36)->nullable()->unique();
            $table->timestamp('opened_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_sends', function (Blueprint $table) {
            $table->dropUnique(['open_token']);
            $table->dropColumn(['open_token', 'opened_at']);
        });
    }
};
