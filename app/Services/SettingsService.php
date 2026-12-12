<?php

namespace App\Services;

use App\Models\Media;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class SettingsService
{
    private const string CACHE_KEY = 'settings';

    private const string DEFAULT_LOGO = '/image/logo.png';

    /** @return array<string, mixed> */
    public function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn (): array => Setting::all()->pluck('value', 'key')->all());
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    /** @param  array<string, mixed>  $values */
    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * What every page needs to show the company's identity.
     *
     * @return array{name: string, logo: string}
     */
    public function branding(): array
    {
        $name = $this->get('company_name_'.app()->getLocale()) ?? config('app.name');
        $logoId = $this->get('logo_media_id');

        return [
            'name' => $name,
            'logo' => ($logoId ? Media::query()->whereKey($logoId)->first()?->url() : null) ?? self::DEFAULT_LOGO,
        ];
    }
}
