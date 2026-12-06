<?php

namespace Tests\Unit;

use App\Support\Nrc;
use PHPUnit\Framework\TestCase;

class NrcTest extends TestCase
{
    public function test_it_matches_an_english_nrc_code_directly(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '12/KaMaYa(N)012827',
            '12',
            'KaMaYa',
            '(N)',
            '012827'
        ));
    }

    public function test_it_matches_alternate_english_spellings(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '12/UKaMa(N)111111',
            '12',
            'OKaMa',
            '(N)',
            '111111'
        ));
    }

    public function test_it_matches_an_english_nrc_from_myanmar_input(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '12/KaMaYa(N)012827',
            '၁၂',
            'ကမရ',
            '(နိုင်)',
            '၀၁၂၈၂၇'
        ));
    }

    public function test_it_matches_abbreviated_township_codes(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '12/BHN(N)018245',
            '၁၂',
            'ဗဟန',
            '(နိုင်)',
            '၀၁၈၂၄၅'
        ));
    }

    public function test_it_matches_guest_citizenship_and_unpadded_numbers(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '12/LaThaNa(Ei)000111',
            '၁၂',
            'လသန',
            '(ဧည့်)',
            '၁၁၁'
        ));
    }

    public function test_it_does_not_confuse_ka_and_kha(): void
    {
        $this->assertFalse(Nrc::matchesStored(
            '12/KhaMaNa(N)000001',
            '၁၂',
            'ကမန',
            '(နိုင်)',
            '000001'
        ));
    }

    public function test_it_folds_doubled_letters_in_township_codes(): void
    {
        $this->assertTrue(Nrc::matchesStored(
            '14/PaThanNa(N)123456',
            '၁၄',
            'ပသန',
            '(နိုင်)',
            '123456'
        ));
    }

    public function test_either_nrc_of_a_joint_holding_matches(): void
    {
        $stored = "7/KaWaNa(N)087069\n7/KaWaNa(N)087071";

        $this->assertTrue(Nrc::matchesStored($stored, '7', 'KaWaNa', '(N)', '087069'));
        $this->assertTrue(Nrc::matchesStored($stored, '7', 'KaWaNa', '(N)', '087071'));
        $this->assertFalse(Nrc::matchesStored($stored, '7', 'KaWaNa', '(N)', '000000'));
        $this->assertSame(
            ['7/KaWaNa(N)087069', '7/KaWaNa(N)087071'],
            Nrc::codes('7/KaWaNa(N) 087069, 7/KaWaNa(N)087071')
        );
    }
}
