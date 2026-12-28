<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            // An event key and its parameters, not a sentence: every reader
            // gets the text in their own language (App\Support\EventText).
            $table->string('action');
            $table->json('params')->nullable();
            $table->boolean('client_visible')->default(false);
            $table->nullableMorphs('entity');
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['client_id', 'client_visible']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
