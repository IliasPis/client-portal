<?php

namespace App\Http\Requests\Admin;

use App\Enums\WebsiteStatus;
use App\Http\Requests\Concerns\ChecksReferences;
use App\Models\Website;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WebsiteRequest extends FormRequest
{
    use ChecksReferences;

    public function authorize(): bool
    {
        $website = $this->route('website');

        return $website ? $this->user()->can('update', $website) : $this->user()->can('create', Website::class);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $website = $this->route('website');

        return [
            // Services, requests and maintenance logs hang on the website. If
            // it moved to another client, that client would see all of them.
            'client_id' => $website ? ['exclude'] : ['required', ...$this->clientId()],
            'name' => ['required', 'string', 'max:255'],
            'domain' => [
                'required', 'string', 'max:255',
                Rule::unique('websites', 'domain')->ignore($website),
            ],
            // Rendered as links, so the scheme has to be one a browser opens
            // as a page and not "javascript:".
            'production_url' => ['nullable', 'url:http,https', 'max:255'],
            'staging_url' => ['nullable', 'url:http,https', 'max:255'],
            'cms' => ['nullable', 'string', 'max:64'],
            'wp_version' => ['nullable', 'string', 'max:32'],
            'woo_version' => ['nullable', 'string', 'max:32'],
            'theme' => ['nullable', 'string', 'max:255'],
            'hosting_provider' => ['nullable', 'string', 'max:255'],
            'hosting_package' => ['nullable', 'string', 'max:255'],
            'server' => ['nullable', 'string', 'max:255'],
            'server_ip' => ['nullable', 'ip'],
            'php_version' => ['nullable', 'string', 'max:16'],
            'database_name' => ['nullable', 'string', 'max:255'],
            'cdn_provider' => ['nullable', 'string', 'max:255'],
            'cloudflare_enabled' => ['boolean'],
            'ssl_provider' => ['nullable', 'string', 'max:255'],
            'ssl_expires_at' => ['nullable', 'date'],
            'analytics_id' => ['nullable', 'string', 'max:255'],
            'search_console' => ['nullable', 'string', 'max:255'],
            'smtp_provider' => ['nullable', 'string', 'max:255'],
            'backup_provider' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(WebsiteStatus::class)],
            'internal_notes' => ['nullable', 'string', 'max:10000'],
            'client_visible_notes' => ['nullable', 'string', 'max:10000'],
        ];
    }
}
