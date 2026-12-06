<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionSection;
use App\Models\Shareholder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionController extends Controller
{
    public function index(): View
    {
        return view('admin.questions', [
            'sections' => QuestionSection::query()->with('questions')->orderBy('position')->get(),
        ]);
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:500'],
        ]);

        QuestionSection::query()->create([
            'title' => trim($data['title']),
            'position' => QuestionSection::nextPosition(),
        ]);

        return back()->with('status', 'အပိုင်းကို ထည့်ပြီးပါပြီ။');
    }

    public function updateSection(Request $request, QuestionSection $section): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:500'],
        ]);

        $section->update(['title' => trim($data['title'])]);

        return back()->with('status', 'အပိုင်းခေါင်းစဉ်ကို ပြင်ပြီးပါပြီ။');
    }

    public function destroySection(QuestionSection $section): RedirectResponse
    {
        if ($section->questions()->exists()) {
            return back()->withErrors([
                'section' => 'မေးခွန်းများ ရှိနေသေးသောကြောင့် အပိုင်းကို ဖျက်၍မရပါ။',
            ]);
        }

        $section->delete();

        return back()->with('status', 'အပိုင်းကို ဖျက်ပြီးပါပြီ။');
    }

    public function moveSection(Request $request, QuestionSection $section): RedirectResponse
    {
        $this->swapPosition($section, $request, QuestionSection::query());

        return back();
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedQuestion($request);
        $data['position'] = Question::nextPosition((int) $data['question_section_id']);
        $data['is_active'] = $request->boolean('is_active');

        Question::query()->create($data);

        return back()->with('status', 'မေးခွန်းကို ထည့်ပြီးပါပြီ။');
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $data = $this->validatedQuestion($request);
        $data['is_active'] = $request->boolean('is_active');

        if ((int) $data['question_section_id'] !== (int) $question->question_section_id) {
            $data['position'] = Question::nextPosition((int) $data['question_section_id']);
        }

        $question->update($data);

        return back()->with('status', 'မေးခွန်းကို ပြင်ပြီးပါပြီ။');
    }

    public function destroy(Question $question): RedirectResponse
    {
        if ($question->responses()->exists() || $this->legacyAnswersExist($question)) {
            return back()->withErrors([
                'question' => 'အဖြေများ ရှိပြီးသားမို့ ဖျက်၍မရပါ။ မေးခွန်းကို ပိတ်ထားနိုင်ပါသည်။',
            ]);
        }

        $question->delete();

        return back()->with('status', 'မေးခွန်းကို ဖျက်ပြီးပါပြီ။');
    }

    public function move(Request $request, Question $question): RedirectResponse
    {
        $this->swapPosition(
            $question,
            $request,
            Question::query()->where('question_section_id', $question->question_section_id),
        );

        return back();
    }

    /**
     * @return array{question_section_id: int, body: string}
     */
    private function validatedQuestion(Request $request): array
    {
        $data = $request->validate([
            'question_section_id' => ['required', 'integer', 'exists:question_sections,id'],
            'body' => ['required', 'string', 'max:5000'],
        ]);

        return [
            'question_section_id' => (int) $data['question_section_id'],
            'body' => trim($data['body']),
        ];
    }

    private function legacyAnswersExist(Question $question): bool
    {
        $slot = (int) $question->legacy_slot;
        if ($slot < 1 || $slot > 8) {
            return false;
        }

        $column = 'answer'.$slot;

        return Shareholder::query()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->exists();
    }

    private function swapPosition(Question|QuestionSection $item, Request $request, $query): void
    {
        $direction = $request->validate([
            'direction' => ['required', 'in:up,down'],
        ])['direction'];

        $neighbor = (clone $query)
            ->where('position', $direction === 'up' ? '<' : '>', $item->position)
            ->orderBy('position', $direction === 'up' ? 'desc' : 'asc')
            ->first();

        if ($neighbor === null) {
            return;
        }

        $current = $item->position;
        $item->update(['position' => $neighbor->position]);
        $neighbor->update(['position' => $current]);
    }
}
