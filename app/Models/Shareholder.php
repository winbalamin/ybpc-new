<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Shareholder extends Model
{
    protected $fillable = [
        'name',
        'nrc_number',
        'share_cert',
        'phone',
        'email',
        'address',
        'nrc_front',
        'nrc_back',
        'answer1',
        'answer2',
        'answer3',
        'answer4',
        'answer5',
        'answer6',
        'answer7',
        'answer8',
        'checked',
        'access_ip_address',
    ];

    public function isRegistered(): bool
    {
        return $this->phone !== null && trim($this->phone) !== '';
    }

    public function responses(): HasMany
    {
        return $this->hasMany(ShareholderResponse::class);
    }

    public function responseText(Question $question): string
    {
        $response = $this->responses->firstWhere('question_id', $question->id);
        if ($response !== null && $response->answer !== null && $response->answer !== '') {
            return $response->answer;
        }

        $slot = (int) $question->legacy_slot;
        if ($slot >= 1 && $slot <= 8) {
            return (string) ($this->{'answer'.$slot} ?? '');
        }

        return '';
    }

    public function photoUrl(string $side): ?string
    {
        $path = $side === 'front' ? $this->nrc_front : $this->nrc_back;
        if ($path === null || $path === '' || ! str_starts_with($path, 'nrc/')) {
            return null;
        }

        return route('admin.shareholders.photo', ['shareholder' => $this, 'side' => $side]);
    }

    public function deletePhotos(): void
    {
        foreach (['nrc_front', 'nrc_back'] as $column) {
            $path = $this->{$column};
            if (is_string($path) && str_starts_with($path, 'nrc/') && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }
    }

    /**
     * @return array<string, null>
     */
    public static function blankRegistration(): array
    {
        return [
            'phone' => null,
            'email' => null,
            'address' => null,
            'nrc_front' => null,
            'nrc_back' => null,
            'answer1' => null,
            'answer2' => null,
            'answer3' => null,
            'answer4' => null,
            'answer5' => null,
            'answer6' => null,
            'answer7' => null,
            'answer8' => null,
            'access_ip_address' => null,
        ];
    }
}
