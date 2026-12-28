<?php

use App\Models\Client;
use App\Models\User;

beforeEach(function () {
    $this->staff = User::factory()->staff()->create();
    $this->contact = User::factory()->contactOf(Client::factory()->create())->create();
});

test('guests are sent to the sign-in page', function (string $path) {
    $this->get($path)->assertRedirect(route('login'));
})->with(['/dashboard', '/admin/dashboard', '/portal/dashboard', '/profile', '/notifications']);

test('one address leads each side to its own dashboard', function () {
    $this->actingAs($this->staff)->get('/dashboard')->assertRedirect(route('admin.dashboard'));
    $this->actingAs($this->contact)->get('/dashboard')->assertRedirect(route('client.dashboard'));
});

test('each side opens its own dashboard and not the other one', function () {
    $this->actingAs($this->staff)->get('/admin/dashboard')->assertOk();
    $this->actingAs($this->staff)->get('/portal/dashboard')->assertRedirect(route('admin.dashboard'));

    $this->actingAs($this->contact)->get('/portal/dashboard')->assertOk();
    $this->actingAs($this->contact)->get('/admin/dashboard')->assertRedirect(route('client.dashboard'));
});

test('no page of the team opens for a contact', function () {
    $routes = collect(app('router')->getRoutes()->getRoutesByName())
        ->filter(fn ($route, string $name) => str_starts_with($name, 'admin.'));

    expect($routes)->not->toBeEmpty();

    foreach ($routes as $route) {
        expect($route->gatherMiddleware())->toContain('auth', 'verified', 'side.staff');
    }
});

test('an account without a role reaches neither side', function () {
    $nobody = User::factory()->create();

    $this->actingAs($nobody)->get('/admin/dashboard')->assertForbidden();
    $this->actingAs($nobody)->get('/portal/dashboard')->assertForbidden();
});

test('the staff role alone is not enough for somebody who belongs to a client', function () {
    $this->contact->assignRole('admin');

    $this->actingAs($this->contact)->get('/admin/dashboard')->assertRedirect(route('client.dashboard'));
});

test('an address with a word instead of a number is not found', function () {
    $this->actingAs($this->staff)->get('/admin/clients/abc')->assertNotFound();
});
