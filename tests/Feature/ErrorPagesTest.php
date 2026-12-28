<?php

use App\Models\User;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Inertia\Testing\AssertableInertia as Assert;

test('an unknown address shows a page of the portal', function () {
    $this->get('/nowhere')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page->component('Error')->where('status', 404));
});

test('a page without permission says so in the language of the account', function () {
    $this->actingAs(User::factory()->staff()->create(['locale' => 'el']))
        ->get(route('admin.auditLog'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
            ->where('locale', 'el'));
});

test('a program gets the error without a page', function () {
    $this->getJson('/nowhere')->assertNotFound()->assertJsonStructure(['message']);
});

test('a form that was open for too long keeps its page and explains why', function (Closure $fault, string $message) {
    Route::post('/fault', $fault)->middleware('web');

    $this->from(route('login'))
        ->post('/fault')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['session' => __($message)]);
})->with([
    'expired session' => [fn () => throw new TokenMismatchException, 'auth.expired'],
    'too many requests' => [fn () => abort(429), 'auth.too_many_requests'],
]);
