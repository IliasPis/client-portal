<?php

use App\Models\User;
use Illuminate\Support\Arr;

/** @return list<string> */
function textKeys(string $locale): array
{
    $framework = base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en');
    $keys = [];

    foreach (glob(lang_path('en/*.php')) as $file) {
        $name = basename($file, '.php');
        $texts = require lang_path("{$locale}/{$name}.php");

        // Laravel completes the English files with its own texts.
        if ($locale === 'en' && is_file("{$framework}/{$name}.php")) {
            $texts = array_replace_recursive(require "{$framework}/{$name}.php", $texts);
        }

        $texts = Arr::except($texts, ['attributes', 'custom']);
        $keys = [...$keys, ...array_map(fn (string $key) => "{$name}.{$key}", array_keys(Arr::dot($texts)))];
    }

    return Arr::sort($keys);
}

test('every text of the server exists in every language', function () {
    foreach (config('portal.locales') as $locale) {
        expect(array_values(textKeys($locale)))->toBe(array_values(textKeys('en')), "Texts missing in {$locale}.");
    }
});

test('every text of the interface exists in every language', function () {
    $keys = fn (string $locale) => array_keys(Arr::dot(
        json_decode(file_get_contents(resource_path("js/lang/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR),
    ));
    $expected = $keys('en');
    sort($expected);

    foreach (config('portal.locales') as $locale) {
        $actual = $keys($locale);
        sort($actual);

        expect($actual)->toBe($expected, "Texts missing in {$locale}.");
    }
});

test('every value of a list or a status has a label in every language', function () {
    foreach (config('portal.locales') as $locale) {
        $texts = json_decode(file_get_contents(resource_path("js/lang/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);

        foreach ($texts['enums'] as $name => $labels) {
            $enum = 'App\\Enums\\'.ucfirst($name);

            expect(array_keys($labels))->toBe(array_column($enum::cases(), 'value'), "Labels of {$name} in {$locale}.");
        }
    }
});

test('emails and pages use the same words for a status', function () {
    foreach (config('portal.locales') as $locale) {
        $texts = json_decode(file_get_contents(resource_path("js/lang/{$locale}.json")), true, flags: JSON_THROW_ON_ERROR);
        $statuses = require lang_path("{$locale}/statuses.php");

        expect($texts['enums']['ticketStatus'])->toBe($statuses['ticket'])
            ->and($texts['enums']['taskStatus'])->toBe($statuses['task']);
    }
});

test('messages about a form come in the language of the account', function () {
    $this->actingAs(User::factory()->staff()->create(['locale' => 'el']))
        ->post(route('admin.clients.store'), [])
        ->assertSessionHasErrors(['company_name' => 'Το πεδίο «επωνυμία» είναι υποχρεωτικό.']);
});
