<?php

use App\Enums\Role;
use App\Models\ServiceType;
use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\ServiceCatalogueSeeder;

test('request categories can be managed per service type', function () {
    $type = ServiceType::factory()->create();
    $this->actingAs(User::factory()->staff(Role::Admin)->create());

    foreach (['First', 'Second'] as $name) {
        $this->post(route('admin.ticketCategories.store', $type), ['name' => $name, 'creates_task' => true])
            ->assertSessionHasNoErrors();
    }

    expect($type->ticketCategories()->pluck('sort_order', 'name')->all())->toBe(['First' => 1, 'Second' => 2]);

    $category = $type->ticketCategories()->first();
    $this->put(route('admin.ticketCategories.update', $category), ['name' => 'Renamed', 'is_active' => false]);
    expect($category->fresh())->name->toBe('Renamed')->is_active->toBeFalse();

    $this->delete(route('admin.ticketCategories.destroy', $category));
    expect($type->ticketCategories()->count())->toBe(1);
});

test('without the permission the categories stay as they are', function () {
    $type = ServiceType::factory()->create();
    $category = $type->ticketCategories()->create(['name' => 'Question']);
    $this->actingAs(User::factory()->staff()->create());

    $this->post(route('admin.ticketCategories.store', $type), ['name' => 'New'])->assertForbidden();
    $this->put(route('admin.ticketCategories.update', $category), ['name' => 'Other'])->assertForbidden();
    $this->delete(route('admin.ticketCategories.destroy', $category))->assertForbidden();
});

test('running the catalogue again repeats nothing and keeps changes', function () {
    $this->seed(ServiceCatalogueSeeder::class);
    $category = TicketCategory::where('name', 'Shipping problem')->sole();
    $category->update(['is_active' => false]);
    $count = TicketCategory::count();

    $this->seed(ServiceCatalogueSeeder::class);

    expect(TicketCategory::count())->toBe($count)
        ->and($category->fresh()->is_active)->toBeFalse();
});
