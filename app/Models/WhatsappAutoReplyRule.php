<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsappAutoReplyRule extends Model
{
    protected $fillable = [
        'whatsapp_account_id',
        'name',
        'trigger_type',
        'trigger_value',
        'response_message',
        'is_active',
        'priority',
        'cooldown_minutes',
        'match_count',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'priority' => 'integer',
        'cooldown_minutes' => 'integer',
        'match_count' => 'integer',
    ];

    public function account(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(WhatsappAutoReplyLog::class);
    }

    /**
     * Check if the given message text matches this rule's trigger.
     */
    public function matches(string $messageText): bool
    {
        $text = trim(strtolower($messageText));
        $trigger = trim(strtolower($this->trigger_value));

        return match ($this->trigger_type) {
            'exact' => $text === $trigger,
            'contains' => str_contains($text, $trigger),
            'starts_with' => str_starts_with($text, $trigger),
            'regex' => (bool) @preg_match($trigger, $text),
            default => false,
        };
    }
}
