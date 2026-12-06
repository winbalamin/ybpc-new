<?php

namespace Tests\Feature;

use App\Models\Question;
use App\Models\QuestionSection;
use App\Models\Shareholder;
use App\Models\ShareholderResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_open_the_question_page(): void
    {
        $this->get('/admin/questions')->assertRedirect('/admin/login');
    }

    public function test_admin_can_add_a_question_and_it_appears_on_registration(): void
    {
        $admin = User::factory()->create();
        $section = QuestionSection::query()->first();

        $this->actingAs($admin)->post('/admin/questions', [
            'question_section_id' => $section->id,
            'body' => 'စမ်းသပ်မေးခွန်း-ယူနစ်',
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHas('status');

        $this->get('/')->assertOk()->assertSee('စမ်းသပ်မေးခွန်း-ယူနစ်');
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('မေးခွန်း 9');
    }

    public function test_a_closed_question_is_hidden_from_registration(): void
    {
        $admin = User::factory()->create();
        $question = Question::orderedActive()->first();

        $this->actingAs($admin)->put('/admin/questions/'.$question->id, [
            'question_section_id' => $question->question_section_id,
            'body' => $question->body,
        ])->assertRedirect();

        $question->refresh();
        $this->assertFalse($question->is_active);
        $this->get('/')->assertDontSee($question->body, false);
    }

    public function test_a_question_with_answers_cannot_be_deleted(): void
    {
        $admin = User::factory()->create();
        $question = Question::orderedActive()->first();
        $shareholder = Shareholder::query()->create([
            'name' => 'ကိုကျော်',
            'nrc_number' => '12/KaMaYa(N)012827',
            'checked' => 'No',
        ]);
        ShareholderResponse::query()->create([
            'shareholder_id' => $shareholder->id,
            'question_id' => $question->id,
            'answer' => 'အတည်ပြုပါသည်',
        ]);

        $this->actingAs($admin)
            ->delete('/admin/questions/'.$question->id)
            ->assertRedirect()
            ->assertSessionHasErrors('question');

        $this->assertModelExists($question);
    }

    public function test_an_empty_section_can_be_removed(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post('/admin/sections', [
            'title' => 'ယာယီအပိုင်း',
        ])->assertRedirect()->assertSessionHas('status');

        $section = QuestionSection::query()->where('title', 'ယာယီအပိုင်း')->first();
        $this->actingAs($admin)
            ->delete('/admin/sections/'.$section->id)
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertModelMissing($section);
    }
}
