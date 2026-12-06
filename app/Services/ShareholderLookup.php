<?php

namespace App\Services;

use App\Models\Shareholder;
use App\Support\Nrc;
use Illuminate\Support\Collection;

class ShareholderLookup
{
    /**
     * @return Collection<int, Shareholder>
     */
    public function find(string $prefix, string $township, string $citizen, string $number): Collection
    {
        $state = Nrc::digits($prefix);
        $code = $state.'/';

        return Shareholder::query()
            ->where(function ($query) use ($code) {
                $query->where('nrc_number', 'like', $code.'%')
                    ->orWhere('nrc_number', 'like', "%\n".$code.'%')
                    ->orWhere('nrc_number', 'like', '%,'.$code.'%')
                    ->orWhere('nrc_number', 'like', '%, '.$code.'%')
                    ->orWhere('nrc_number', 'like', '%;'.$code.'%')
                    ->orWhere('nrc_number', 'like', '%; '.$code.'%');
            })
            ->orderBy('id')
            ->get()
            ->filter(fn (Shareholder $shareholder) => Nrc::matchesStored(
                (string) $shareholder->nrc_number,
                $prefix,
                $township,
                $citizen,
                $number
            ))
            ->values();
    }
}
