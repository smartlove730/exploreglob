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
        Schema::create('whatsapp_auto_reply_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('whatsapp_account_id')->constrained('whatsapp_accounts')->cascadeOnDelete();
            $table->foreignId('whatsapp_contact_id')->constrained('whatsapp_contacts')->cascadeOnDelete();
            $table->foreignId('whatsapp_conversation_id')->constrained('whatsapp_conversations')->cascadeOnDelete();
            $table->foreignId('whatsapp_message_id')->nullable()->constrained('whatsapp_messages')->nullOnDelete();
            $table->foreignId('whatsapp_auto_reply_rule_id')->nullable()->constrained('whatsapp_auto_reply_rules')->nullOnDelete();
            $table->string('reply_type', 20); // welcome, away, keyword, opt_out_ack, opt_in_ack
            $table->text('trigger_text')->nullable(); // what the user said
            $table->text('response_text'); // what we sent back
            $table->string('status', 20)->default('sent'); // sent, failed
            $table->text('error_message')->nullable();
            $table->timestamps();

            // Index for cooldown lookups
            $table->index(['whatsapp_contact_id', 'reply_type', 'created_at'], 'wa_autoreply_cooldown_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_auto_reply_logs');
    }
};
