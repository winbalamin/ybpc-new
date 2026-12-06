<?php

namespace App\Support;

class Nrc
{
    private const DIGITS = [
        '၀' => '0',
        '၁' => '1',
        '၂' => '2',
        '၃' => '3',
        '၄' => '4',
        '၅' => '5',
        '၆' => '6',
        '၇' => '7',
        '၈' => '8',
        '၉' => '9',
    ];

    /**
     * Consonant syllables used by the existing English NRC records.
     * ရ is stored as Ya in this dataset. ဃ is stored as Ga.
     *
     * @var array<string, string>
     */
    private const CONS = [
        'က' => 'Ka',
        'ခ' => 'Kha',
        'ဂ' => 'Ga',
        'ဃ' => 'Ga',
        'င' => 'Nga',
        'စ' => 'Sa',
        'ဆ' => 'Sa',
        'ဇ' => 'Za',
        'ဈ' => 'Za',
        'ည' => 'Nya',
        'ဋ' => 'Ta',
        'ဌ' => 'Hta',
        'ဍ' => 'Da',
        'ဎ' => 'Da',
        'ဏ' => 'Na',
        'တ' => 'Ta',
        'ထ' => 'Hta',
        'ဒ' => 'Da',
        'ဓ' => 'Da',
        'န' => 'Na',
        'ပ' => 'Pa',
        'ဖ' => 'Pha',
        'ဗ' => 'Ba',
        'ဘ' => 'Ba',
        'မ' => 'Ma',
        'ယ' => 'Ya',
        'ရ' => 'Ya',
        'လ' => 'La',
        'ဝ' => 'Wa',
        'သ' => 'Tha',
        'ဟ' => 'Ha',
        'ဠ' => 'La',
        'အ' => 'Ah',
        'ဥ' => 'U',
        'ဦ' => 'U',
    ];

    /**
     * Alternate spellings that already appear in the shareholder list.
     *
     * @var array<string, list<string>>
     */
    private const ALT = [
        'အ' => ['Ah', 'A', 'Aha'],
        'ဥ' => ['U', 'Oh', 'Oo'],
        'ဦ' => ['U', 'Oh', 'Oo'],
    ];

    /**
     * @return list<string>
     */
    public static function citizenCodes(string $citizen): array
    {
        $citizen = trim($citizen);

        return match ($citizen) {
            '(နိုင်)', 'နိုင်', 'N', '(N)' => ['N'],
            '(ဧည့်)', 'ဧည့်', 'E', 'Ei', '(E)', '(Ei)' => ['E', 'Ei'],
            '(ပြု)', 'ပြု', 'P', '(P)' => ['P'],
            '(ယာယီ)', 'ယာယီ', 'T', 'Y' => ['T', 'Y'],
            default => [$citizen],
        };
    }

    public static function digits(string $value): string
    {
        return strtr(trim($value), self::DIGITS);
    }

    /**
     * @return list<string>
     */
    public static function romanizeTownship(string $myanmar): array
    {
        $chars = preg_split('//u', trim($myanmar), -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false || $chars === []) {
            return [];
        }

        $options = [''];
        foreach ($chars as $char) {
            $pieces = self::ALT[$char] ?? (isset(self::CONS[$char]) ? [self::CONS[$char]] : null);
            if ($pieces === null) {
                return [];
            }

            $next = [];
            foreach ($options as $prefix) {
                foreach ($pieces as $piece) {
                    $next[] = $prefix.$piece;
                }
            }
            $options = $next;
        }

        return array_values(array_unique($options));
    }

    /**
     * @return list<string>
     */
    private static function townshipCandidates(string $township): array
    {
        $romanized = self::romanizeTownship($township);
        if ($romanized !== []) {
            return $romanized;
        }

        $township = trim($township);
        if (! preg_match('/^[A-Za-z]+$/', $township)) {
            return [];
        }

        $aliases = [$township];
        if (preg_match('/^O(?=[A-Z])/', $township)) {
            $rest = substr($township, 1);
            $aliases[] = 'U'.$rest;
            $aliases[] = 'Oh'.$rest;
            $aliases[] = 'Oo'.$rest;
        }
        if (preg_match('/^Ah(?=[A-Z])/', $township)) {
            $rest = substr($township, 2);
            $aliases[] = 'A'.$rest;
            $aliases[] = 'Aha'.$rest;
        } elseif (preg_match('/^A(?=[A-Z])/', $township)) {
            $rest = substr($township, 1);
            $aliases[] = 'Ah'.$rest;
            $aliases[] = 'Aha'.$rest;
        }

        return array_values(array_unique($aliases));
    }

    /**
     * One shareholder can hold several NRC codes, one per line or separated by commas.
     * Any one of those codes identifies that shareholder.
     *
     * @return list<string>
     */
    public static function codes(string $stored): array
    {
        $stored = trim($stored);
        if ($stored === '') {
            return [];
        }

        $parts = preg_split('/\s*(?:\R+|[;,])\s*/u', $stored) ?: [];
        $codes = [];
        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }
            $codes[] = self::normalize($part) ?? $part;
        }

        return array_values(array_unique($codes));
    }

    public static function normalize(string $code): ?string
    {
        $code = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}\x{00A0}]/u', '', $code) ?? $code;
        $code = trim($code);
        if (! preg_match('/^(\d{1,2})\s*\/\s*([A-Za-z]+)\s*\(\s*([A-Za-z]+)\s*\)\s*(\d+)\s*$/', $code, $match)) {
            return null;
        }

        return $match[1].'/'.$match[2].'('.$match[3].')'.$match[4];
    }

    public static function matchesStored(
        string $stored,
        string $prefix,
        string $township,
        string $citizen,
        string $number
    ): bool {
        foreach (self::codes($stored) as $code) {
            if (self::matchesCode($code, $prefix, $township, $citizen, $number)) {
                return true;
            }
        }

        return false;
    }

    private static function matchesCode(
        string $stored,
        string $prefix,
        string $township,
        string $citizen,
        string $number
    ): bool {
        if (! preg_match('/^(\d+)\/([A-Za-z]+)\(([A-Za-z]+)\)(\d+)$/', trim($stored), $match)) {
            return false;
        }

        $prefix = self::digits($prefix);
        $number = self::digits($number);
        if ($match[1] !== $prefix || ! self::sameNumber($match[4], $number)) {
            return false;
        }

        $citizens = array_map('strtoupper', self::citizenCodes($citizen));
        if (! in_array(strtoupper($match[3]), $citizens, true)) {
            return false;
        }

        $storedTown = $match[2];
        foreach (self::townshipCandidates($township) as $candidate) {
            if (strcasecmp($storedTown, $candidate) === 0 || self::fold($storedTown) === self::fold($candidate)) {
                return true;
            }

            if (preg_match('/^[A-Z]{2,5}$/', $storedTown) && self::initials($storedTown) === self::initials($candidate)) {
                return true;
            }
        }

        return false;
    }

    private static function sameNumber(string $left, string $right): bool
    {
        $left = ltrim($left, '0');
        $right = ltrim($right, '0');

        return ($left === '' ? '0' : $left) === ($right === '' ? '0' : $right);
    }

    private static function fold(string $code): string
    {
        $code = strtolower($code);

        return preg_replace('/(.)\1+/u', '$1', $code) ?? $code;
    }

    private static function initials(string $code): string
    {
        preg_match_all('/[A-Z]/', $code, $matches);

        return implode('', $matches[0]);
    }
}
