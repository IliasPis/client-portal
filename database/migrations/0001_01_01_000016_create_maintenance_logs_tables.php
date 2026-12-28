<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('website_id')->constrained()->cascadeOnDelete();
            $table->foreignId('performed_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('performed_at')->index();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->text('notes_internal')->nullable();
            $table->text('notes_client')->nullable();
            // Visible by default, unlike notes and tasks: a maintenance log
            // exists to show the client what was done.
            $table->boolean('client_visible')->default(true);
            $table->timestamps();
        });

        Schema::create('maintenance_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_log_id')->constrained()->cascadeOnDelete();
            $table->string('item_key');
            $table->timestamps();

            $table->unique(['maintenance_log_id', 'item_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_items');
        Schema::dropIfExists('maintenance_logs');
    }
};
