<?php

namespace Tests\Feature;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BrandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_branding(): void
    {
        $this->get('/admin/branding')->assertRedirect('/admin/login');
        $this->post('/admin/branding', ['main_title' => 'အသစ်'])->assertRedirect('/admin/login');
    }

    public function test_admin_can_change_the_main_title_shown_on_registration(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/branding', [
            'main_title' => 'နှစ်ပတ်လည် အစည်းအဝေး ၂၀၂၆',
        ])->assertRedirect('/admin/branding');

        $this->get('/')->assertOk()->assertSee('နှစ်ပတ်လည် အစည်းအဝေး ၂၀၂၆');
        $this->assertSame('နှစ်ပတ်လည် အစည်းအဝေး ၂၀၂၆', SiteSetting::current()->main_title);
    }

    public function test_admin_can_replace_and_restore_the_logo(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/branding', [
            'main_title' => SiteSetting::DEFAULT_TITLE,
            'logo' => UploadedFile::fake()->image('logo.png', 120, 40),
        ])->assertRedirect('/admin/branding');

        $setting = SiteSetting::query()->first();
        $this->assertNotNull($setting->logo_path);
        Storage::disk('public')->assertExists($setting->logo_path);
        $this->get('/')->assertOk()->assertSee('/branding/logo', false);
        $this->get('/branding/logo')->assertOk();

        $this->actingAs($admin)->post('/admin/branding', [
            'main_title' => SiteSetting::DEFAULT_TITLE,
            'remove_logo' => '1',
        ])->assertRedirect('/admin/branding');

        Storage::disk('public')->assertMissing($setting->logo_path);
        $this->assertNull(SiteSetting::query()->first()->logo_path);
        $this->get('/')->assertOk()->assertSee('assets/images/logo-text.png', false);
    }
}
