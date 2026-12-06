<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuestionSection;
use App\Models\Shareholder;
use App\Models\ShareholderResponse;
use App\Services\ShareholderLookup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function create(): View
    {
        return view('register.index', [
            'sections' => QuestionSection::forRegistration(),
        ]);
    }

    public function lookup(Request $request, ShareholderLookup $lookup): JsonResponse
    {
        $data = $request->validate($this->nrcFieldRules());

        $resolved = $this->resolve($lookup, $data);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }

        return response()->json([
            'success' => true,
            'person' => [
                'id' => $resolved->id,
                'name' => $resolved->name,
                'nrc_number' => str_replace("\n", ', ', (string) $resolved->nrc_number),
            ],
        ]);
    }

    public function store(Request $request, ShareholderLookup $lookup): JsonResponse
    {
        $questions = Question::orderedActive();
        $rules = $this->nrcFieldRules() + [
            'shareholder_id' => ['required', 'integer'],
            'phone' => ['required', 'string', 'max:50', 'regex:/^[0-9]+$/'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['required', 'string', 'max:255'],
            'nrc_front' => ['required', 'file', 'mimes:jpg,jpeg', 'max:5120'],
            'nrc_back' => ['required', 'file', 'mimes:jpg,jpeg', 'max:5120'],
        ];
        $messages = [
            'phone.required' => 'ဖုန်းနံပါတ် ဖြည့်ပါ။',
            'phone.regex' => 'ဖုန်းနံပါတ်တွင် ကိန်းဂဏန်းသာ ထည့်ပါ။',
            'address.required' => 'နေရပ်လိပ်စာ ဖြည့်ပါ။',
            'email.email' => 'အီးမေးလ် မှားယွင်းနေပါသည်။',
            'nrc_front.required' => 'မှတ်ပုံတင် ဓာတ်ပုံ (ရှေ့) တင်ပါ။',
            'nrc_front.mimes' => 'မှတ်ပုံတင် ဓာတ်ပုံ (ရှေ့) သည် JPG ဖိုင်ဖြစ်ရပါမည်။',
            'nrc_back.required' => 'မှတ်ပုံတင် ဓာတ်ပုံ (ကျော) တင်ပါ။',
            'nrc_back.mimes' => 'မှတ်ပုံတင် ဓာတ်ပုံ (ကျော) သည် JPG ဖိုင်ဖြစ်ရပါမည်။',
        ];

        foreach ($questions as $index => $question) {
            $key = 'answers.'.$question->id;
            $label = 'မေးခွန်း '.($index + 1);
            $rules[$key] = ['required', Rule::in(config('agm.answers'))];
            $messages[$key.'.required'] = $label.' ကို ရွေးပါ။';
            $messages[$key.'.in'] = $label.' ၏ အဖြေ မမှန်ပါ။';
        }

        $data = $request->validate($rules, $messages);
        $resolved = $this->resolve($lookup, $data);
        if ($resolved instanceof JsonResponse) {
            return $resolved;
        }

        if ((int) $resolved->id !== (int) $data['shareholder_id']) {
            return $this->error('မှတ်ပုံတင်နံပါတ် မှားယွင်းနေပါသည်။ YBPC အစုရှယ်ယာရှင်များသာ မှတ်ပုံတင် နံပါတ် အမှန်ဖြင့် စာရင်းသွင်းနိုင်ပါမည်။', 404);
        }

        $stored = [];
        try {
            DB::transaction(function () use ($request, $data, $resolved, $questions, &$stored) {
                $shareholder = Shareholder::query()->whereKey($resolved->id)->lockForUpdate()->first();
                if ($shareholder === null) {
                    throw new \RuntimeException('missing');
                }
                if ($shareholder->isRegistered()) {
                    throw new \RuntimeException('registered');
                }

                $stored[] = $front = $request->file('nrc_front')->store('nrc', 'local');
                $stored[] = $back = $request->file('nrc_back')->store('nrc', 'local');

                $legacy = [];
                foreach ($questions as $question) {
                    ShareholderResponse::query()->create([
                        'shareholder_id' => $shareholder->id,
                        'question_id' => $question->id,
                        'answer' => $data['answers'][$question->id],
                    ]);
                    $slot = (int) $question->legacy_slot;
                    if ($slot >= 1 && $slot <= 8) {
                        $legacy['answer'.$slot] = $data['answers'][$question->id];
                    }
                }

                $shareholder->update([
                    'phone' => $data['phone'],
                    'email' => $data['email'] ?? null,
                    'address' => $data['address'],
                    'nrc_front' => $front,
                    'nrc_back' => $back,
                    'access_ip_address' => $request->ip(),
                ] + $legacy);
            });
        } catch (\RuntimeException $exception) {
            Storage::disk('local')->delete($stored);
            if ($exception->getMessage() === 'registered') {
                return $this->error('ဤရှယ်ယာရှင် စာရင်းသွင်းထားပြီး ဖြစ်ပါသည်။ ထပ်မံ စာရင်းသွင်း၍ မရပါ။', 400);
            }

            return $this->error('မှတ်ပုံတင်နံပါတ် မှားယွင်းနေပါသည်။ YBPC အစုရှယ်ယာရှင်များသာ မှတ်ပုံတင် နံပါတ် အမှန်ဖြင့် စာရင်းသွင်းနိုင်ပါမည်။', 404);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($stored);
            throw $exception;
        }

        return response()->json([
            'success' => true,
            'message' => 'ကျေးဇူးတင်ပါသည် လူကြီးမင်း၏ ဖုန်းနံပတ် '.$data['phone'].' ဖြင့် နှစ်ပတ်လည်အစည်းအဝေးတက်ရောက်ရန် စာရင်းသွင်းပြီးပါပြီ။',
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    private function nrcFieldRules(): array
    {
        return [
            'prefix' => ['required', 'string', 'in:1,2,3,4,5,6,7,8,9,10,11,12,13,14'],
            'township' => ['required', 'string', 'max:40'],
            'citizen' => ['required', 'string', 'max:20'],
            'number' => ['required', 'string', 'max:20'],
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function resolve(ShareholderLookup $lookup, array $data): Shareholder|JsonResponse
    {
        $matches = $lookup->find(
            (string) $data['prefix'],
            (string) ($data['township'] ?? ''),
            (string) ($data['citizen'] ?? ''),
            (string) $data['number'],
        );
        if ($matches->isEmpty()) {
            return $this->error('မှတ်ပုံတင်နံပါတ် မှားယွင်းနေပါသည်။ YBPC အစုရှယ်ယာရှင်များသာ မှတ်ပုံတင် နံပါတ် အမှန်ဖြင့် စာရင်းသွင်းနိုင်ပါမည်။', 404);
        }

        $names = $matches->map(fn (Shareholder $shareholder) => trim((string) $shareholder->name))->unique();
        if ($names->count() > 1) {
            return $this->error('ဤမှတ်ပုံတင်နံပါတ်နှင့် တူသော ရှယ်ယာရှင် တစ်ဦးထက်မက ရှိနေပါသည်။ ရုံးသို့ ဆက်သွယ်ပါ။', 409);
        }

        if ($matches->contains(fn (Shareholder $shareholder) => $shareholder->isRegistered())) {
            return $this->error('ဤရှယ်ယာရှင် စာရင်းသွင်းထားပြီး ဖြစ်ပါသည်။ ထပ်မံ စာရင်းသွင်း၍ မရပါ။', 400);
        }

        return $matches->first();
    }

    private function error(string $message, int $status): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }
}
