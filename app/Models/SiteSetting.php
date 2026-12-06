<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    public const DEFAULT_TITLE = 'YBPC ၏ အထူးအထွေထွေအစည်းအဝေး နှင့် နဝမအကြိမ်မြောက် နှစ်ပတ်လည်အထွေထွေအစည်းအဝေး';

    protected $fillable = [
        'main_title',
        'logo_path',
    ];

    public static function current(): self
    {
        if (app()->bound('site.setting')) {
            return app('site.setting');
        }

        $setting = static::query()->firstOrCreate(
            ['id' => 1],
            ['main_title' => self::DEFAULT_TITLE],
        );
        app()->instance('site.setting', $setting);

        return $setting;
    }

    public function logoUrl(): string
    {
        if ($this->hasCustomLogo()) {
            return route('branding.logo', ['v' => $this->updated_at?->getTimestamp()]);
        }

        return asset('assets/images/logo-text.png');
    }

    public function hasCustomLogo(): bool
    {
        return is_string($this->logo_path)
            && str_starts_with($this->logo_path, 'branding/')
            && ! str_contains($this->logo_path, '..')
            && Storage::disk('public')->exists($this->logo_path);
    }
}
