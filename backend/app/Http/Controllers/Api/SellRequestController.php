<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SendSms;
use App\Models\SellRequest;
use App\Pricing\PriceService;
use App\Support\Mobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class SellRequestController extends Controller
{
    /** POST /api/v1/sell-requests — public; signed-in customers are linked to the request. */
    public function store(Request $request): JsonResponse
    {
        $request->merge(['mobile' => Mobile::normalize($request->input('mobile')) ?? $request->input('mobile')]);
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'mobile' => ['required', 'regex:/^09\d{9}$/'],
            'metal' => ['required', Rule::in(['silver', 'gold'])],
            'form' => ['required', Rule::in(array_keys(SellRequest::FORMS))],
            'weight_grams' => ['required', 'numeric', 'min:0.1', 'max:1000000'],
            'purity' => ['nullable', 'string', 'max:20'],
            'city' => ['nullable', 'string', 'max:60'],
            'note' => ['nullable', 'string', 'max:1000'],
            'website' => ['prohibited'],   // honeypot: hidden from people, bots fill it
        ], ['mobile.regex' => 'شمارهٔ موبایل درست نیست.', 'website.prohibited' => 'درخواست پذیرفته نشد.']);

        $quotes = Cache::get(PriceService::SNAPSHOT_KEY)['quotes'] ?? [];
        $rate = $quotes[$data['metal'] === 'gold' ? 'gold-18' : 'silver-999-9']['price'] ?? null;

        $sell = SellRequest::create($data + [
            'code' => SellRequest::newCode(),
            'user_id' => $request->user('sanctum')?->id,
            'quoted_rate' => $rate ? (int) round($rate) : null,
            'ip' => $request->ip(),
        ]);
        SendSms::dispatch(null, 'admin_sell_request', [$sell->code, $sell->mobile], true);

        return response()->json(['code' => $sell->code], 201);
    }
}
