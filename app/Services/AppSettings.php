<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

class AppSettings
{
    public const REGISTRATION_ALLOW_ROLE_SELECTION = 'registration.allow_role_selection';

    private const CACHE_PREFIX = 'app_setting:';

    public function allowRegistrationRoleSelection(): bool
    {
        return (bool) $this->get(self::REGISTRATION_ALLOW_ROLE_SELECTION, true);
    }

    public function setAllowRegistrationRoleSelection(bool $enabled): void
    {
        $this->set(self::REGISTRATION_ALLOW_ROLE_SELECTION, $enabled);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return Cache::rememberForever(self::CACHE_PREFIX.$key, function () use ($key, $default): mixed {
            $setting = Setting::query()->where('key', $key)->first();

            if ($setting === null) {
                return $default;
            }

            return $setting->value['data'] ?? $default;
        });
    }

    public function set(string $key, mixed $value): void
    {
        Setting::query()->updateOrCreate(
            ['key' => $key],
            ['value' => ['data' => $value]],
        );

        Cache::forget(self::CACHE_PREFIX.$key);
    }
}
