<?php

namespace Database\Factories;

use App\Enums\DocumentType;
use App\Models\Client;
use App\Models\Document;
use App\Models\File;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Document> */
class DocumentFactory extends Factory
{
    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'client_id' => Client::factory(),
            'type' => DocumentType::Contract,
            'uploaded_by_user_id' => User::factory(),
            'file_id' => fn (array $attributes) => File::create([
                'storage_disk' => 'local',
                'storage_key' => 'documents/'.fake()->uuid().'.pdf',
                'original_filename' => 'contract.pdf',
                'mime_type' => 'application/pdf',
                'size_bytes' => 1024,
                'uploaded_by_user_id' => $attributes['uploaded_by_user_id'],
            ])->id,
            'visible_to_client' => true,
        ];
    }
}
