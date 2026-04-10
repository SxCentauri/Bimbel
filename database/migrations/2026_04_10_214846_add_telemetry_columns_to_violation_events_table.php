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
        Schema::table('violation_events', function (Blueprint $table) {
            $table->string('event_type', 32)->nullable()->after('trigger');
            $table->unsignedInteger('hidden_duration_ms')->nullable()->after('client_ts');
            $table->boolean('internal_navigation')->default(false)->after('hidden_duration_ms');
            $table->boolean('has_user_interacted')->default(false)->after('internal_navigation');
            $table->json('trace_payload')->nullable()->after('has_user_interacted');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('violation_events', function (Blueprint $table) {
            $table->dropColumn(['event_type', 'hidden_duration_ms', 'internal_navigation', 'has_user_interacted', 'trace_payload']);
        });
    }
};
