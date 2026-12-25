<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappAutoReplyLog extends Model
{
    protected $fillable = [
        'whatsapp_account_id',
        'whatsapp_contact_id',
        'whatsapp_conversation_id',
        'whatsapp_message_id',
        'whatsapp_auto_reply_rule_id',
        'reply_type',
        'trigger_text',
        'response_text',
        'status',
        'error_message',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(WhatsappContact::class, 'whatsapp_contact_id');
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(WhatsappConversation::class, 'whatsapp_conversation_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(WhatsappMessage::class, 'whatsapp_message_id');
    }

    public function rule(): BelongsTo
    {
        return $this->belongsTo(WhatsappAutoReplyRule::class, 'whatsapp_auto_reply_rule_id');
    }
}
