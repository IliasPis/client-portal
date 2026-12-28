<?php

namespace App\Models;

use App\Models\Concerns\BelongsToWebsite;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'website_id', 'performed_by_user_id', 'performed_at', 'duration_minutes', 'notes_internal',
    'notes_client', 'client_visible',
])]
class MaintenanceLog extends Model
{
    use BelongsToWebsite;

    /** @var array<string, mixed> */
    protected $attributes = [
        'client_visible' => true,
    ];

    protected function casts(): array
    {
        return [
            'performed_at' => 'date:Y-m-d',
            'client_visible' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }

    /** @return HasMany<MaintenanceItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(MaintenanceItem::class);
    }
}
