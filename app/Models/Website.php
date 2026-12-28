<?php

namespace App\Models;

use App\Enums\TicketStatus;
use App\Enums\WebsiteStatus;
use App\Models\Concerns\BelongsToClient;
use Database\Factories\WebsiteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'client_id', 'name', 'domain', 'production_url', 'staging_url', 'cms', 'wp_version', 'woo_version',
    'theme', 'hosting_provider', 'hosting_package', 'server', 'server_ip', 'php_version', 'database_name',
    'cdn_provider', 'cloudflare_enabled', 'ssl_provider', 'ssl_expires_at', 'analytics_id',
    'search_console', 'smtp_provider', 'backup_provider', 'status', 'internal_notes', 'client_visible_notes',
])]
class Website extends Model
{
    /** @use HasFactory<WebsiteFactory> */
    use BelongsToClient, HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'cloudflare_enabled' => 'boolean',
            'ssl_expires_at' => 'date:Y-m-d',
            'status' => WebsiteStatus::class,
        ];
    }

    /** @return HasMany<Service, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /** @return HasMany<Ticket, $this> */
    public function openTickets(): HasMany
    {
        return $this->tickets()->whereIn('status', TicketStatus::open());
    }

    /** @return HasMany<MaintenanceLog, $this> */
    public function maintenanceLogs(): HasMany
    {
        return $this->hasMany(MaintenanceLog::class)->orderByDesc('performed_at')->orderByDesc('id');
    }

    /** @return HasMany<Note, $this> */
    public function notes(): HasMany
    {
        return $this->hasMany(Note::class);
    }
}
