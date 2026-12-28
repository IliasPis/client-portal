<?php

namespace App\Models;

use App\Enums\ContactRight;
use App\Enums\DocumentType;
use App\Models\Concerns\BelongsToClient;
use App\Models\Concerns\BelongsToWebsite;
use Database\Factories\DocumentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['client_id', 'website_id', 'type', 'file_id', 'description', 'visible_to_client', 'uploaded_by_user_id'])]
class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use BelongsToClient, BelongsToWebsite, HasFactory, SoftDeletes;

    /** @var array<string, mixed> */
    protected $attributes = [
        'visible_to_client' => false,
    ];

    protected function casts(): array
    {
        return [
            'type' => DocumentType::class,
            'visible_to_client' => 'boolean',
        ];
    }

    /** @return BelongsTo<File, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(File::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function visibleTo(Builder $query, User $contact): void
    {
        $query->where('client_id', $contact->client_id)
            ->where('visible_to_client', true)
            ->when(
                ! $contact->hasContactRight(ContactRight::ViewDocuments),
                fn (Builder $query) => $query->whereRaw('1 = 0'),
            );
    }
}
