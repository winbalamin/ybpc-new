<?php

namespace App\Services;

use App\Models\Shareholder;
use App\Support\Nrc;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ShareholderImporter
{
    /**
     * @return array{imported: int, skipped: int, errors: list<string>}
     */
    public function import(string $path): array
    {
        try {
            $reader = IOFactory::createReaderForFile($path);
            $reader->setReadDataOnly(true);
            $spreadsheet = $reader->load($path);
        } catch (\Throwable) {
            throw new \RuntimeException('Excel ဖိုင် ဖတ်၍မရပါ။');
        }

        $rows = $spreadsheet->getSheet(0)->toArray(null, true, true, false);
        $spreadsheet->disconnectWorksheets();

        if ($rows === []) {
            throw new \RuntimeException('အမည် နှင့် မှတ်ပုံတင်နံပါတ် ကော်လံ ပါရပါမည်။');
        }

        $columns = $this->columns(array_shift($rows));
        $existing = [];
        foreach (Shareholder::query()->pluck('nrc_number') as $number) {
            foreach (Nrc::codes((string) $number) as $code) {
                $existing[$code] = true;
            }
        }
        $seen = [];
        $inserts = [];
        $errors = [];
        $skipped = 0;
        $now = now();

        foreach ($rows as $offset => $row) {
            $line = $offset + 2;
            $name = $this->text($row[$columns['name']] ?? null);
            $nrc = $this->text($row[$columns['nrc']] ?? null);
            if ($name === '' && $nrc === '') {
                continue;
            }
            if ($name === '' || $nrc === '') {
                $errors[] = 'အတန်း '.$line.' တွင် အမည် နှင့် မှတ်ပုံတင်နံပါတ် နှစ်ခုလုံး ဖြည့်ပါ။';

                continue;
            }
            $codes = Nrc::codes($nrc);
            $nrc = implode("\n", $codes);
            if ($codes === [] || mb_strlen($name) > 255 || mb_strlen($nrc) > 255) {
                $errors[] = $codes === []
                    ? 'အတန်း '.$line.' တွင် မှတ်ပုံတင်နံပါတ် ဖြည့်ပါ။'
                    : 'အတန်း '.$line.' သည် စာလုံးအရေအတွက် ၂၅၅ ထက် များနေပါသည်။';

                continue;
            }
            $duplicate = false;
            foreach ($codes as $code) {
                if (isset($existing[$code]) || isset($seen[$code])) {
                    $duplicate = true;
                    break;
                }
            }
            if ($duplicate) {
                $skipped++;

                continue;
            }

            foreach ($codes as $code) {
                $seen[$code] = true;
            }
            $inserts[] = [
                'name' => $name,
                'nrc_number' => $nrc,
                'checked' => 'No',
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if ($inserts === [] && $errors === [] && $skipped === 0) {
            throw new \RuntimeException('တင်သွင်းရန် အချက်အလက် မရှိပါ။');
        }

        DB::transaction(function () use ($inserts) {
            foreach (array_chunk($inserts, 200) as $chunk) {
                Shareholder::query()->insert($chunk);
            }
        });

        return [
            'imported' => count($inserts),
            'skipped' => $skipped,
            'errors' => array_slice($errors, 0, 20),
        ];
    }

    /**
     * @param  array{imported: int, skipped: int, errors: list<string>}  $result
     */
    public function message(array $result): string
    {
        $message = 'တင်သွင်းပြီး '.$result['imported'].' ယောက်။ ရှိပြီးသား '.$result['skipped'].' ယောက်ကို ကျော်ခဲ့သည်။';
        if ($result['errors'] !== []) {
            $message .= ' '.implode(' ', $result['errors']);
        }

        return $message;
    }

    public function template(): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Import');
        $sheet->fromArray([['အမည်', 'မှတ်ပုံတင်နံပါတ်']]);
        $sheet->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1B6CA8']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getColumnDimension('A')->setWidth(36);
        $sheet->getColumnDimension('B')->setWidth(28);
        $sheet->freezePane('A2');

        $example = $spreadsheet->createSheet();
        $example->setTitle('Example');
        $example->fromArray([
            ['အမည်', 'မှတ်ပုံတင်နံပါတ်'],
            ['ကိုကျော်', '12/KaMaYa(N)012827'],
            ['Daw Mya Mya', '12/DaGaNa(N)045678'],
            ['U Than Mg, Daw Malar', "7/KaWaNa(N)087069\n7/KaWaNa(N)087071"],
            ['ဤစာမျက်နှာသည် နမူနာသာဖြစ်သည်။ ပူးတွဲပိုင်ဆိုင်ပါက မှတ်ပုံတင်အားလုံးကို တစ်ကွက်တည်း ထည့်ပါ။ တစ်ယောက် စာရင်းသွင်းလျှင် ရပါသည်။', ''],
        ]);
        $example->getStyle('A1:B1')->applyFromArray([
            'font' => ['bold' => true],
        ]);
        $example->getStyle('B4')->getAlignment()->setWrapText(true);
        $example->getRowDimension(4)->setRowHeight(32);
        $example->mergeCells('A5:B5');
        $example->getColumnDimension('A')->setWidth(72);
        $example->getColumnDimension('B')->setWidth(28);

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, 'shareholder-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * @param  list<mixed>  $headers
     * @return array{name: int, nrc: int}
     */
    private function columns(array $headers): array
    {
        $name = null;
        $nrc = null;
        foreach ($headers as $index => $header) {
            $key = mb_strtolower($this->text($header));
            if (in_array($key, ['အမည်', 'name'], true)) {
                $name = $index;
            }
            if (in_array($key, ['မှတ်ပုံတင်နံပါတ်', 'မှတ်ပုံတင်', 'nrc', 'nrc_number', 'nrc number'], true)) {
                $nrc = $index;
            }
        }

        if ($name === null || $nrc === null) {
            throw new \RuntimeException('အမည် နှင့် မှတ်ပုံတင်နံပါတ် ကော်လံ ပါရပါမည်။');
        }

        return ['name' => $name, 'nrc' => $nrc];
    }

    private function text(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        return trim((string) $value);
    }
}
