<?php

use App\Enums\ContactTitle;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('contact_title')->default(ContactTitle::Employee);
            $table->boolean('is_primary')->default(false);
            // The rights of App\Enums\ContactRight. Nothing is granted by default.
            $table->boolean('can_view_billing')->default(false);
            $table->boolean('can_view_invoices')->default(false);
            $table->boolean('can_view_requests')->default(false);
            $table->boolean('can_view_documents')->default(false);
            $table->boolean('can_create_requests')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contacts');
    }
};
