<?php

use App\Enums\Priority;
use App\Enums\ReminderOwner;
use App\Enums\ReminderStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            // Null when the system created it, for example renewals:check.
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('owner_type')->default(ReminderOwner::Staff);
            $table->foreignId('client_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->date('remind_at')->index();
            $table->string('priority')->default(Priority::Normal);
            $table->foreignId('assigned_to_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status')->default(ReminderStatus::Upcoming)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['client_id', 'owner_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminders');
    }
};
