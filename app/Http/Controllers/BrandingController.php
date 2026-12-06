<?php

namespace App\Http\Controllers;

use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BrandingController extends Controller
{
    public function edit(): View
    {
        return view('admin.branding');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'main_title' => ['required', 'string', 'max:500'],
            'logo' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'main_title.required' => 'ခေါင်းစဉ် ဖြည့်ပါ။',
            'main_title.max' => 'ခေါင်းစဉ်သည် စာလုံး ၅၀၀ ထက် မရှည်ရပါ။',
            'logo.mimes' => 'လိုဂိုသည် JPG, PNG သို့မဟုတ် WEBP ဖြစ်ရပါမည်။',
            'logo.max' => 'လိုဂိုသည် 2MB ထက် မကြီးရပါ။',
        ]);

        $setting = SiteSetting::current();
        $setting->main_title = trim($data['main_title']);

        if ($request->hasFile('logo')) {
            $this->deleteLogo($setting->logo_path);
            $setting->logo_path = $request->file('logo')->store('branding', 'public');
        } elseif ($request->boolean('remove_logo')) {
            $this->deleteLogo($setting->logo_path);
            $setting->logo_path = null;
        }

        $setting->save();

        return redirect()
            ->route('admin.branding.edit')
            ->with('status', 'ခေါင်းစဉ်နှင့် လိုဂိုကို သိမ်းပြီးပါပြီ။');
    }

    public function logo(): BinaryFileResponse
    {
        $setting = SiteSetting::current();
        if ($setting->hasCustomLogo()) {
            return response()->file(Storage::disk('public')->path((string) $setting->logo_path));
        }

        return response()->file(public_path('assets/images/logo-text.png'));
    }

    private function deleteLogo(?string $path): void
    {
        if (! is_string($path) || ! str_starts_with($path, 'branding/') || str_contains($path, '..')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
