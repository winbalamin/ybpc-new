<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionSection extends Model
{
    protected $fillable = [
        'title',
        'position',
    ];

    public function questions(): HasMany
    {
        return $this->hasMany(Question::class)->orderBy('position');
    }

    /**
     * Sections that still have a question shown on the registration form.
     *
     * @return Collection<int, self>
     */
    public static function forRegistration(): Collection
    {
        return static::query()
            ->with(['questions' => function ($query) {
                $query->where('is_active', true)->orderBy('position');
            }])
            ->orderBy('position')
            ->get()
            ->filter(fn (self $section) => $section->questions->isNotEmpty())
            ->values();
    }

    public static function nextPosition(): int
    {
        return ((int) static::query()->max('position')) + 1;
    }
}
