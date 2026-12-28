<?php

use App\Enums\ClientStatus;
use App\Enums\Priority;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->string('company_name');
            $table->string('contact_name')->nullable();
            $table->string('vat_number')->nullable()->unique();
            $table->string('tax_office')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->text('address')->nullable();
            $table->string('billing_email')->nullable();
            $table->string('technical_email')->nullable();
            $table->string('status')->default(ClientStatus::Lead)->index();
            $table->string('priority')->default(Priority::Normal)->index();
            $table->date('start_date')->nullable();
            $table->string('next_action')->nullable();
            $table->text('internal_notes')->nullable();
            $table->text('client_visible_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('clients');
    }
};
