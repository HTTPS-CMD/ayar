<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Sms\SmsSender;
use App\Support\Mobile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/** Password-less sign-in: a 5-digit code by SMS, then a Sanctum token. */
class AuthController extends Controller
{
    private const CODE_TTL = 120;

    private const MAX_ATTEMPTS = 5;

    public function sendCode(Request $request, SmsSender $sms): JsonResponse
    {
        $mobile = Mobile::normalize($request->input('mobile'));
        if (! $mobile) {
            throw ValidationException::withMessages(['mobile' => 'شمارهٔ موبایل درست نیست.']);
        }

        // One code per minute per number, ten per hour per IP.
        $perMobile = "otp-mobile:{$mobile}";
        $perIp = 'otp-ip:'.$request->ip();
        if (RateLimiter::tooManyAttempts($perMobile, 1) || RateLimiter::tooManyAttempts($perIp, 10)) {
            $wait = max(RateLimiter::availableIn($perMobile), RateLimiter::tooManyAttempts($perIp, 10) ? RateLimiter::availableIn($perIp) : 0);

            return response()->json(['message' => 'لطفاً کمی صبر کنید و دوباره تلاش کنید.', 'retry_after' => $wait], 429);
        }
        RateLimiter::hit($perMobile, 60);
        RateLimiter::hit($perIp, 3600);

        $code = (string) random_int(10000, 99999);
        Cache::put("otp:{$mobile}", ['hash' => Hash::make($code), 'attempts' => 0], self::CODE_TTL);
        $sms->send($mobile, 'otp', [$code]);

        return response()->json(['mobile' => $mobile, 'expires_in' => self::CODE_TTL, 'retry_after' => 60]);
    }

    public function verify(Request $request): JsonResponse
    {
        $mobile = Mobile::normalize($request->input('mobile'));
        $code = strtr((string) $request->input('code'), ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        $entry = $mobile ? Cache::get("otp:{$mobile}") : null;

        if (! $entry) {
            throw ValidationException::withMessages(['code' => 'کد منقضی شده است. دوباره درخواست کد بدهید.']);
        }
        if ($entry['attempts'] >= self::MAX_ATTEMPTS) {
            Cache::forget("otp:{$mobile}");
            throw ValidationException::withMessages(['code' => 'تعداد تلاش‌ها زیاد بود. دوباره درخواست کد بدهید.']);
        }
        if (! Hash::check($code, $entry['hash'])) {
            $entry['attempts']++;
            Cache::put("otp:{$mobile}", $entry, self::CODE_TTL);
            throw ValidationException::withMessages(['code' => 'کد درست نیست.']);
        }
        Cache::forget("otp:{$mobile}");

        $user = User::firstOrCreate(['mobile' => $mobile]);
        $token = $user->createToken('web', ['customer'], now()->addDays(30))->plainTextToken;

        return response()->json(['token' => $token, 'user' => $this->userJson($user)]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json($this->userJson($request->user()));
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'national_code' => ['nullable', 'string', function ($attr, $value, $fail) {
                if ($value !== null && ! Mobile::validNationalCode($value)) {
                    $fail('کد ملی درست نیست.');
                }
            }],
        ]);
        $request->user()->update($data);

        return response()->json($this->userJson($request->user()->fresh()));
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['ok' => true]);
    }

    private function userJson(User $u): array
    {
        return ['id' => $u->id, 'name' => $u->name, 'mobile' => $u->mobile, 'national_code' => $u->national_code];
    }
}
