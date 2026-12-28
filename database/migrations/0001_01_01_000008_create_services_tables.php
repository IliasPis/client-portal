<?php

use App\Enums\BillingCycle;
use App\Enums\ServiceStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Decides which detail table a service of this type uses, see
            // App\Services\ServiceDetailSynchronizer.
            $table->string('category');
            $table->timestamps();

            $table->unique(['name', 'category']);
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('website_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('service_type_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('provider')->nullable();
            $table->date('start_date')->nullable();
            $table->date('expiration_date')->nullable()->index();
            $table->string('billing_cycle')->default(BillingCycle::Yearly);
            // What the service costs the team. Never leaves the staff side.
            $table->decimal('internal_cost', 10, 2)->nullable();
            $table->decimal('client_price', 10, 2)->nullable();
            $table->boolean('auto_renewal')->default(false);
            $table->string('status')->default(ServiceStatus::Active)->index();
            $table->text('notes_internal')->nullable();
            $table->text('notes_client')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('service_hosting_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('package')->nullable();
            $table->string('server')->nullable();
            $table->string('ip')->nullable();
            $table->string('storage')->nullable();
            $table->timestamps();
        });

        Schema::create('service_domain_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('registrar')->nullable();
            $table->text('nameservers')->nullable();
            $table->string('dns_provider')->nullable();
            $table->timestamps();
        });

        Schema::create('service_maintenance_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('plan')->nullable();
            $table->unsignedInteger('included_hours')->default(0);
            $table->unsignedInteger('used_hours')->default(0);
            $table->string('sla')->nullable();
            $table->timestamps();
        });

        Schema::create('service_license_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('license_type')->nullable();
            $table->string('purchased_by')->default('us');
            $table->string('license_status')->default('active');
            $table->timestamps();
        });

        // One row per service, expiry date and threshold: the unique key is
        // what stops renewals:check from sending the same warning twice.
        Schema::create('renewal_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_id')->constrained()->cascadeOnDelete();
            $table->date('expiration_date');
            $table->unsignedSmallInteger('days_before');
            $table->timestamp('created_at')->useCurrent();

            $table->unique(['service_id', 'expiration_date', 'days_before']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('renewal_notices');
        Schema::dropIfExists('service_license_details');
        Schema::dropIfExists('service_maintenance_details');
        Schema::dropIfExists('service_domain_details');
        Schema::dropIfExists('service_hosting_details');
        Schema::dropIfExists('services');
        Schema::dropIfExists('service_types');
    }
};
