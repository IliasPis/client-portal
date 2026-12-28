<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * The interface offers the same statuses, categories and rights as the
 * server and links to the same routes. Both lists are written from here
 * instead of being kept in step by hand; the check in GitHub Actions fails
 * when somebody forgets to run this command.
 */
#[Signature('portal:typescript')]
#[Description('Write the enums and route names of the server into TypeScript files for the interface')]
class ExportTypeScript extends Command
{
    public function handle(): int
    {
        $folder = resource_path('js/generated');

        File::ensureDirectoryExists($folder);
        File::put("{$folder}/enums.ts", $this->enums());
        $this->components->info('Enums written.');

        return $this->call('ziggy:generate', ['path' => 'resources/js/generated/routes.ts', '--types-only' => true]);
    }

    private function enums(): string
    {
        $entries = collect(File::files(app_path('Enums')))
            ->map(fn ($file) => $file->getBasename('.php'))
            ->sort()
            ->map(function (string $name): string {
                $values = array_column("App\\Enums\\{$name}"::cases(), 'value');

                return sprintf("    %s: ['%s'],\n", Str::camel($name), implode("', '", $values));
            })
            ->implode('');

        return <<<TS
            // Written by "php artisan portal:typescript". Do not edit.

            export const enums = {
            {$entries}} as const;

            export type EnumName = keyof typeof enums;
            export type EnumValue<Name extends EnumName> = (typeof enums)[Name][number];

            TS;
    }
}
