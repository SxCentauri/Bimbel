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
        Schema::create('violation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('ujian_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('hasil_id')->nullable();
            $table->string('event_id', 64)->nullable()->index();
            $table->string('page_session_id', 64)->nullable()->index();
            $table->string('trigger', 32)->nullable();
            $table->string('visibility_state', 16)->nullable();
            $table->bigInteger('client_ts')->nullable();
            $table->timestamp('received_at')->useCurrent();
            $table->boolean('counted')->default(false);
            $table->string('decision_reason', 64)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('url', 512)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('violation_events');
    }
};
