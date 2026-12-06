<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Question extends Model
{
    protected $fillable = [
        'question_section_id',
        'body',
        'position',
        'legacy_slot',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'legacy_slot' => 'integer',
        ];
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(QuestionSection::class, 'question_section_id');
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ShareholderResponse::class);
    }

    /**
     * @return Collection<int, self>
     */
    public static function ordered(): Collection
    {
        return static::query()
            ->with('section')
            ->get()
            ->sortBy(fn (self $question) => sprintf('%06d-%06d', $question->section->position, $question->position))
            ->values();
    }

    /**
     * @return Collection<int, self>
     */
    public static function orderedActive(): Collection
    {
        return static::ordered()->where('is_active', true)->values();
    }

    public static function nextPosition(int $sectionId): int
    {
        return ((int) static::query()->where('question_section_id', $sectionId)->max('position')) + 1;
    }

    public static function serial(int $number): string
    {
        $digits = strtr((string) $number, [
            '0' => '၀',
            '1' => '၁',
            '2' => '၂',
            '3' => '၃',
            '4' => '၄',
            '5' => '၅',
            '6' => '၆',
            '7' => '၇',
            '8' => '၈',
            '9' => '၉',
        ]);

        return '('.$digits.')';
    }

    public function textWithoutSerial(): string
    {
        $body = preg_replace('/^\s*[\(（]\s*[0-9၀-၉]+\s*[\)）]\s*/u', '', (string) $this->body) ?? (string) $this->body;

        return ltrim($body);
    }
}
