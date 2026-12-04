<?php

namespace App\Modules\Administration\Services;

use App\Modules\Administration\Models\Setting;

class SettingService
{
    public function all()
    {
        return Setting::query()->orderBy('key')->get();
    }

    public function updateMany(array $settings)
    {
        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(
                ['key' => $key],
                ['value' => ['value' => $value]]
            );
        }

        return $this->all();
    }
}
