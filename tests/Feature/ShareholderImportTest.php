<?php

namespace Tests\Feature;

use App\Models\Shareholder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Tests\TestCase;

class ShareholderImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_import_shareholders(): void
    {
        $this->get('/admin/shareholders/import-template')->assertRedirect('/admin/login');
        $this->post('/admin/shareholders/import')->assertRedirect('/admin/login');
    }

    public function test_template_has_name_and_nrc_columns_plus_examples(): void
    {
        $admin = User::factory()->create();

        $response = $this->actingAs($admin)->get('/admin/shareholders/import-template');
        $response->assertOk();
        $this->assertStringContainsString(
            'shareholder-import-template.xlsx',
            (string) $response->headers->get('content-disposition')
        );

        $path = $this->writeSpreadsheet($response->streamedContent());
        $spreadsheet = IOFactory::load($path);
        $import = $spreadsheet->getSheetByName('Import')->toArray();
        $example = $spreadsheet->getSheetByName('Example')->toArray();

        $this->assertSame(['အမည်', 'မှတ်ပုံတင်နံပါတ်'], array_slice($import[0], 0, 2));
        $this->assertSame('ကိုကျော်', $example[1][0]);
        $this->assertSame('12/KaMaYa(N)012827', $example[1][1]);
        $this->assertSame('Daw Mya Mya', $example[2][0]);
        $this->assertSame('12/DaGaNa(N)045678', $example[2][1]);
    }

    public function test_admin_can_import_shareholders_and_skip_duplicates(): void
    {
        $admin = User::factory()->create();
        Shareholder::query()->create([
            'name' => 'ရှိပြီး',
            'nrc_number' => '12/KaMaYa(N)012827',
            'checked' => 'No',
        ]);

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['အမည်', 'မှတ်ပုံတင်နံပါတ်'],
            ['ရှိပြီး', '12/KaMaYa(N)012827'],
            ['ဦးအောင်', '12/DaGaNa(N)045678'],
            ['', ''],
            ['နာမည်မပါ', ''],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'shareholders');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);

        $this->actingAs($admin)->postJson('/admin/shareholders/import', [
            'file' => new UploadedFile($path, 'shareholders.xlsx', null, null, true),
        ])->assertOk()
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('skipped', 1);

        $this->assertDatabaseHas('shareholders', [
            'name' => 'ဦးအောင်',
            'nrc_number' => '12/DaGaNa(N)045678',
            'checked' => 'No',
        ]);
        $this->assertSame(2, Shareholder::query()->count());
    }

    public function test_joint_owners_import_as_one_shareholder(): void
    {
        $admin = User::factory()->create();
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['အမည်', 'မှတ်ပုံတင်နံပါတ်'],
        ]);
        $sheet->setCellValue('A2', 'U Than Mg, Daw Malar');
        $sheet->setCellValue('B2', "7/KaWaNa(N)087069\n7/KaWaNa(N)087071");
        $sheet->setCellValue('A3', 'U Than Mg');
        $sheet->setCellValue('B3', '7/KaWaNa(N)087069');
        $path = tempnam(sys_get_temp_dir(), 'shareholders');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);

        $this->actingAs($admin)->postJson('/admin/shareholders/import', [
            'file' => new UploadedFile($path, 'shareholders.xlsx', null, null, true),
        ])->assertOk()
            ->assertJsonPath('imported', 1)
            ->assertJsonPath('skipped', 1);

        $this->assertSame(1, Shareholder::query()->count());
        $this->assertDatabaseHas('shareholders', [
            'name' => 'U Than Mg, Daw Malar',
            'nrc_number' => "7/KaWaNa(N)087069\n7/KaWaNa(N)087071",
        ]);
    }

    public function test_import_requires_both_columns(): void
    {
        $admin = User::factory()->create();
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getActiveSheet()->fromArray([
            ['အမည်', 'မှတ်ပုံတင်နံပါတ်'],
            ['', '12/KaMaYa(N)012827'],
        ]);
        $path = tempnam(sys_get_temp_dir(), 'shareholders');
        (new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save($path);

        $this->actingAs($admin)->postJson('/admin/shareholders/import', [
            'file' => new UploadedFile($path, 'shareholders.xlsx', null, null, true),
        ])->assertStatus(422);

        $this->assertSame(0, Shareholder::query()->count());
    }

    private function writeSpreadsheet(string $contents): string
    {
        $path = tempnam(sys_get_temp_dir(), 'template').'.xlsx';
        file_put_contents($path, $contents);

        return $path;
    }
}
