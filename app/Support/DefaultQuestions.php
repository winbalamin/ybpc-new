<?php

namespace App\Support;

use App\Models\QuestionSection;

class DefaultQuestions
{
    public static function install(): void
    {
        if (QuestionSection::query()->exists()) {
            return;
        }

        foreach (array_values(config('agm.sections')) as $index => $section) {
            $model = QuestionSection::query()->create([
                'title' => $section['title'],
                'position' => $index + 1,
            ]);

            $position = 1;
            foreach ($section['questions'] as $number => $body) {
                $model->questions()->create([
                    'body' => $body,
                    'position' => $position,
                    'legacy_slot' => (int) $number,
                    'is_active' => true,
                ]);
                $position++;
            }
        }
    }
}
