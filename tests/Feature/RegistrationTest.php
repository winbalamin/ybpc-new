<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\Shareholder;
use App\Models\ShareholderResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_page_is_the_registration_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('(N)')
            ->assertSee('အထူးအထွေထွေအစည်းအဝေးတွင် အတည်ပြုချက် ရယူရန်အချက်')
            ->assertSee('(၁) ကုမ္ပဏီသို့ အစုရှယ်ယာ')
            ->assertSee('(၂) ၂၀၂၃-၂၀၂၄ ဘဏ္ဍာနှစ်အတွက် ကုမ္ပဏီ၏ ဒါရိုက်တာအဖွဲ့အစီရင်ခံစာ')
            ->assertDontSee('old-nrc')
            ->assertDontSee('value="company"', false);
    }

    public function test_lookup_finds_a_shareholder_from_english_nrc_fields(): void
    {
        $shareholder = $this->shareholder();

        $this->postJson('/register/lookup', [
            'prefix' => '12',
            'township' => 'KaMaYa',
            'citizen' => '(N)',
            'number' => '012827',
        ])->assertOk()
            ->assertJsonPath('person.id', $shareholder->id)
            ->assertJsonPath('person.name', 'ကိုကျော်');
    }

    public function test_shareholder_can_register_once(): void
    {
        Storage::fake('local');
        $shareholder = $this->shareholder();

        $payload = [
            'prefix' => '12',
            'township' => 'KaMaYa',
            'citizen' => '(N)',
            'number' => '012827',
            'shareholder_id' => $shareholder->id,
            'phone' => '09123456789',
            'email' => 'shareholder@example.com',
            'address' => 'ရန်ကုန်',
            'nrc_front' => UploadedFile::fake()->image('front.jpg'),
            'nrc_back' => UploadedFile::fake()->image('back.jpg'),
            'answers' => $this->registrationAnswers(),
        ];

        $this->post('/register', $payload, ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $shareholder->refresh();
        $this->assertSame('09123456789', $shareholder->phone);
        $this->assertSame('အတည်ပြုပါသည်', $shareholder->answer1);
        $this->assertNotNull($shareholder->nrc_front);
        $this->assertDatabaseHas('shareholder_responses', [
            'shareholder_id' => $shareholder->id,
            'answer' => 'အတည်ပြုပါသည်',
        ]);
        Storage::disk('local')->assertExists($shareholder->nrc_front);

        $this->postJson('/register/lookup', [
            'prefix' => '12',
            'township' => 'KaMaYa',
            'citizen' => '(N)',
            'number' => '012827',
        ])->assertStatus(400);
    }

    public function test_either_joint_owner_registers_the_same_shareholder(): void
    {
        Storage::fake('local');
        $shareholder = $this->shareholder([
            'name' => 'U Than Mg, Daw Malar',
            'nrc_number' => "7/KaWaNa(N)087069\n7/KaWaNa(N)087071",
        ]);

        $this->postJson('/register/lookup', [
            'prefix' => '7',
            'township' => 'KaWaNa',
            'citizen' => '(N)',
            'number' => '087069',
        ])->assertOk()
            ->assertJsonPath('person.id', $shareholder->id)
            ->assertJsonPath('person.name', 'U Than Mg, Daw Malar');

        $this->post('/register', [
            'prefix' => '7',
            'township' => 'KaWaNa',
            'citizen' => '(N)',
            'number' => '087071',
            'shareholder_id' => $shareholder->id,
            'phone' => '09123456789',
            'email' => 'joint@example.com',
            'address' => 'ရန်ကုန်',
            'nrc_front' => UploadedFile::fake()->image('front.jpg'),
            'nrc_back' => UploadedFile::fake()->image('back.jpg'),
            'answers' => $this->registrationAnswers(),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->postJson('/register/lookup', [
            'prefix' => '7',
            'township' => 'KaWaNa',
            'citizen' => '(N)',
            'number' => '087069',
        ])->assertStatus(400);

        $this->assertSame(1, Shareholder::query()->count());
    }

    public function test_admin_can_reset_a_registration(): void
    {
        Storage::fake('local');
        $path = UploadedFile::fake()->image('front.jpg')->store('nrc', 'local');
        $shareholder = $this->shareholder([
            'phone' => '09111111111',
            'address' => 'ရန်ကုန်',
            'nrc_front' => $path,
            'answer1' => 'အတည်ပြုပါသည်',
        ]);
        ShareholderResponse::query()->create([
            'shareholder_id' => $shareholder->id,
            'question_id' => Question::orderedActive()->first()->id,
            'answer' => 'အတည်ပြုပါသည်',
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->postJson('/admin/shareholders/'.$shareholder->id.'/reset')
            ->assertOk()
            ->assertJsonPath('message', 'Done resetting');

        $shareholder->refresh();
        $this->assertNull($shareholder->phone);
        $this->assertNull($shareholder->answer1);
        $this->assertNull($shareholder->nrc_front);
        $this->assertDatabaseMissing('shareholder_responses', [
            'shareholder_id' => $shareholder->id,
        ]);
        Storage::disk('local')->assertMissing($path);
    }

    /**
     * @return array<int, string>
     */
    private function registrationAnswers(): array
    {
        $answers = [];
        foreach (Question::orderedActive() as $question) {
            $answers[$question->id] = 'အတည်ပြုပါသည်';
        }

        return $answers;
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
