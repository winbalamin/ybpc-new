<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\Shareholder;
use App\Models\ShareholderResponse;
use App\Services\ShareholderImporter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DashboardController extends Controller
{
    public function index(): View
    {
        $shareholders = Shareholder::query()->with('responses')->orderBy('id')->get();

        return view('admin.dashboard', [
            'shareholders' => $shareholders,
            'questions' => Question::ordered(),
            'registeredCount' => $shareholders->filter(fn (Shareholder $shareholder) => $shareholder->isRegistered())->count(),
        ]);
    }

    public function template(ShareholderImporter $importer): StreamedResponse
    {
        return $importer->template();
    }

    public function import(Request $request, ShareholderImporter $importer): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
        ], [
            'file.required' => 'Excel ဖိုင် ရွေးပါ။',
            'file.mimes' => 'xlsx, xls သို့မဟုတ် csv ဖိုင်ဖြစ်ရပါမည်။',
            'file.max' => 'ဖိုင်အရွယ်အစား 5 MB ထက် မကြီးရပါ။',
        ]);

        try {
            $result = $importer->import($request->file('file')->getRealPath());
        } catch (\RuntimeException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], 422);
        }

        if ($result['imported'] === 0 && $result['errors'] !== []) {
            return response()->json([
                'success' => false,
                'message' => $importer->message($result),
            ], 422);
        }

        return response()->json([
            'success' => true,
            'message' => $importer->message($result),
            'imported' => $result['imported'],
            'skipped' => $result['skipped'],
        ]);
    }

    public function update(Request $request, Shareholder $shareholder): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'nrc_number' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'အမည် ဖြည့်ပါ။',
            'nrc_number.required' => 'မှတ်ပုံတင်နံပါတ် ဖြည့်ပါ။',
            'email.email' => 'အီးမေးလ် မှားယွင်းနေပါသည်။',
        ]);

        $shareholder->update([
            'name' => trim($data['name']),
            'nrc_number' => trim($data['nrc_number']),
            'phone' => $this->blankToNull($data['phone'] ?? null),
            'email' => $this->blankToNull($data['email'] ?? null),
            'address' => $this->blankToNull($data['address'] ?? null),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'ပြင်ပြီးပါပြီ။',
        ]);
    }

    public function destroy(Shareholder $shareholder): JsonResponse
    {
        $shareholder->deletePhotos();
        $shareholder->responses()->delete();
        $shareholder->delete();

        return response()->json([
            'success' => true,
            'message' => 'ဖျက်ပြီးပါပြီ။',
        ]);
    }

    public function destroyAll(): JsonResponse
    {
        Shareholder::query()->orderBy('id')->chunkById(200, function ($shareholders) {
            foreach ($shareholders as $shareholder) {
                $shareholder->deletePhotos();
            }
        });

        ShareholderResponse::query()->delete();
        Shareholder::query()->delete();

        return response()->json([
            'success' => true,
            'message' => 'အစုရှယ်ယာရှင်အားလုံးကို ဖျက်ပြီးပါပြီ။',
        ]);
    }

    public function updateChecked(Request $request, Shareholder $shareholder): JsonResponse
    {
        $data = $request->validate([
            'checked' => ['required', Rule::in(['Yes', 'No'])],
        ]);

        $shareholder->update(['checked' => $data['checked']]);

        return response()->json([
            'success' => true,
            'message' => 'Shareholder is checked',
        ]);
    }

    public function reset(Shareholder $shareholder): JsonResponse
    {
        if (! $shareholder->isRegistered()) {
            return response()->json([
                'success' => false,
                'message' => 'Shareholder is not found to reset',
            ], 400);
        }

        $shareholder->deletePhotos();
        $shareholder->responses()->delete();
        $shareholder->update(Shareholder::blankRegistration());

        return response()->json([
            'success' => true,
            'message' => 'Done resetting',
        ]);
    }

    public function photo(Shareholder $shareholder, string $side): StreamedResponse
    {
        $path = $side === 'front' ? $shareholder->nrc_front : $shareholder->nrc_back;
        if (! is_string($path) || ! str_starts_with($path, 'nrc/') || ! Storage::disk('local')->exists($path)) {
            abort(404);
        }

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function blankToNull(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }
}
