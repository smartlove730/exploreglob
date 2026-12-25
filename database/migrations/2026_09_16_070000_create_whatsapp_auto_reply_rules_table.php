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
        Schema::create('whatsapp_auto_reply_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_account_id')->constrained('whatsapp_accounts')->cascadeOnDelete();
            $table->string('name'); // human-readable label
            $table->string('trigger_type', 20)->default('contains'); // exact, contains, starts_with, regex
            $table->text('trigger_value'); // keyword or pattern
            $table->text('response_message'); // the reply to send
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('priority')->default(0); // higher = checked first
            $table->unsignedInteger('cooldown_minutes')->default(60); // min time before re-sending to same contact
            $table->unsignedBigInteger('match_count')->default(0); // analytics counter
            $table->timestamps();

            $table->index(['whatsapp_account_id', 'is_active', 'priority'], 'wa_reply_rules_acct_active_prio_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_auto_reply_rules');
    }
};
