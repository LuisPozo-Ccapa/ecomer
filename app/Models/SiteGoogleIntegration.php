<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SiteGoogleIntegration extends Model
{
    protected $fillable = [
        'site_id',
        'google_email',
        'access_token',
        'refresh_token',
        'token_expires_at',
        'ga4_property_id',
        'search_console_site_url',
        'scopes',
    ];

    protected function casts(): array
    {
        return [
            'access_token' => 'encrypted',
            'refresh_token' => 'encrypted',
            'token_expires_at' => 'datetime',
            'scopes' => 'array',
        ];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function isConnected(): bool
    {
        return filled($this->access_token) || filled($this->refresh_token);
    }
}
