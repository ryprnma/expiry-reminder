<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const DECAY_SECONDS = 300;

    private const MAX_PER_ACCOUNT = 5;

    private const MAX_PER_IP = 20;

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => Str::lower(trim($this->input('email')))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $limits = [
            'login:'.sha1($this->validated('email').'|'.$this->ip()) => self::MAX_PER_ACCOUNT,
            'login-ip:'.$this->ip() => self::MAX_PER_IP,
        ];

        foreach ($limits as $key => $maxAttempts) {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                throw ValidationException::withMessages([
                    'email' => 'Too many login attempts. Try again in '.RateLimiter::availableIn($key).' seconds.',
                ]);
            }
        }

        if (! Auth::attempt($this->validated())) {
            foreach (array_keys($limits) as $key) {
                RateLimiter::hit($key, self::DECAY_SECONDS);
            }

            throw ValidationException::withMessages(['email' => 'The email or password is incorrect.']);
        }

        foreach (array_keys($limits) as $key) {
            RateLimiter::clear($key);
        }
    }
}
