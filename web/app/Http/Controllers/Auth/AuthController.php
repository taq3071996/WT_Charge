<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    private const MAX_ATTEMPTS = 5;

    /** POST /register: tạo tài khoản khách hàng rồi đăng nhập luôn. */
    public function register(Request $request): RedirectResponse
    {
        $this->lowercaseEmail($request);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:72', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'max' => ':Attribute quá dài.',
            'email.email' => 'Email chưa đúng.',
            'email.unique' => 'Email này đã có tài khoản.',
            'password.min' => 'Mật khẩu cần tối thiểu 8 ký tự.',
            'password.confirmed' => 'Hai lần nhập mật khẩu chưa giống nhau.',
            'terms.accepted' => 'Bạn cần đồng ý với điều khoản.',
        ], ['name' => 'họ và tên', 'email' => 'email', 'password' => 'mật khẩu']);

        // Không nhận "role" từ form: tài khoản mới luôn là khách hàng (mặc định trong CSDL).
        $user = User::create(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended('/')->with('ok', 'Tạo tài khoản thành công. Chào mừng bạn đến với WT Charge.');
    }

    /** POST /login */
    public function login(Request $request): RedirectResponse
    {
        $this->lowercaseEmail($request);

        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'required' => 'Vui lòng nhập :attribute.',
            'email.email' => 'Email chưa đúng.',
        ], ['email' => 'email', 'password' => 'mật khẩu']);

        // Sai 5 lần thì phải chờ 1 phút, để không dò mật khẩu được.
        $key = 'login|'.Str::transliterate($credentials['email']).'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Bạn đã nhập sai nhiều lần. Vui lòng thử lại sau '.RateLimiter::availableIn($key).' giây.',
            ]);
        }

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            RateLimiter::hit($key);

            // Không nói rõ sai email hay sai mật khẩu, để không lộ email nào có tài khoản.
            throw ValidationException::withMessages(['email' => 'Email hoặc mật khẩu không đúng.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended($request->user()->role === 'admin' ? route('admin.dashboard') : '/');
    }

    /** POST /logout */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('ok', 'Bạn đã đăng xuất.');
    }

    private function lowercaseEmail(Request $request): void
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower($request->input('email'))]);
        }
    }
}
