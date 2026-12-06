<?php

namespace Tests\Feature;

use App\Models\Shareholder;
use App\Models\ShareholderResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShareholderManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_change_shareholders(): void
    {
        $shareholder = $this->shareholder();

        $this->post('/admin/shareholders/'.$shareholder->id.'/update')->assertRedirect('/admin/login');
        $this->post('/admin/shareholders/'.$shareholder->id.'/delete')->assertRedirect('/admin/login');
        $this->post('/admin/shareholders/delete-all')->assertRedirect('/admin/login');
    }

    public function test_admin_can_edit_a_shareholder(): void
    {
        $admin = User::factory()->create();
        $shareholder = $this->shareholder();

        $this->actingAs($admin)->postJson('/admin/shareholders/'.$shareholder->id.'/update', [
            'name' => 'U Edited',
            'nrc_number' => '12/KaMaYa(N)999999',
            'phone' => '',
            'email' => 'edited@example.com',
            'address' => 'ရန်ကုန်',
        ])->assertOk()->assertJsonPath('message', 'ပြင်ပြီးပါပြီ။');

        $shareholder->refresh();
        $this->assertSame('U Edited', $shareholder->name);
        $this->assertSame('12/KaMaYa(N)999999', $shareholder->nrc_number);
        $this->assertNull($shareholder->phone);
        $this->assertSame('edited@example.com', $shareholder->email);
        $this->assertSame('ရန်ကုန်', $shareholder->address);
    }

    public function test_admin_can_delete_one_shareholder(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $path = UploadedFile::fake()->image('front.jpg')->store('nrc', 'local');
        $shareholder = $this->shareholder([
            'nrc_front' => $path,
            'phone' => '09111111111',
        ]);
        ShareholderResponse::query()->create([
            'shareholder_id' => $shareholder->id,
            'question_id' => 1,
            'answer' => 'အတည်ပြုပါသည်',
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/shareholders/'.$shareholder->id.'/delete')
            ->assertOk()
            ->assertJsonPath('message', 'ဖျက်ပြီးပါပြီ။');

        $this->assertModelMissing($shareholder);
        $this->assertDatabaseMissing('shareholder_responses', ['shareholder_id' => $shareholder->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_admin_can_delete_every_shareholder(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $path = UploadedFile::fake()->image('front.jpg')->store('nrc', 'local');
        $this->shareholder(['nrc_front' => $path]);
        $this->shareholder(['name' => 'ဒုတိယ', 'nrc_number' => '12/KaMaYa(N)000002']);

        $this->actingAs($admin)
            ->postJson('/admin/shareholders/delete-all')
            ->assertOk()
            ->assertJsonPath('message', 'အစုရှယ်ယာရှင်အားလုံးကို ဖျက်ပြီးပါပြီ။');

        $this->assertSame(0, Shareholder::query()->count());
        $this->assertSame(1, User::query()->count());
        Storage::disk('local')->assertMissing($path);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function shareholder(array $overrides = []): Shareholder
    {
        return Shareholder::query()->create(array_merge([
            'name' => 'ကိုကျော်',
            'nrc_number' => '12/KaMaYa(N)012827',
            'checked' => 'No',
        ], $overrides));
    }
}
