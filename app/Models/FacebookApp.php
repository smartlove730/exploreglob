<?php

namespace App\Models;

use App\Models\Concerns\BelongsToUserScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FacebookApp extends Model
{
    use BelongsToUserScope;

    protected $fillable = [
        'user_id',
        'name',
        'app_id',
        'app_secret',
        'config_id',
        'webhook_verify_token',
        'webhook_secret',
        'webhook_url',
        'client_token',
        'api_version',
        'redirect_uri',
        'is_active',
        'is_default',
        'last_webhook_received_at',
    ];

    protected $hidden = [
        'app_secret',
        'webhook_secret',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'last_webhook_received_at' => 'datetime',
    ];

    public function accounts(): HasMany
    {
        return $this->hasMany(FacebookAccount::class);
    }

    public function pages(): HasMany
    {
        return $this->hasMany(FacebookPage::class, 'facebook_app_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the effective webhook secret (falls back to app_secret if not explicitly set)
     */
    public function getEffectiveWebhookSecretAttribute(): string
    {
        return (string) ($this->webhook_secret ?: $this->app_secret);
    }

    /**
     * Get the resolved webhook URL
     */
    public function getResolvedWebhookUrlAttribute(): string
    {
        return (string) ($this->webhook_url ?: url('/facebook/webhook'));
    }
}
