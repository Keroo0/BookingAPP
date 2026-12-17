<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class RegisterRequest extends FormRequest
{
    public const EMAIL_TAKEN = 'Email sudah terdaftar.';

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower($email)]);
        }
    }

    /** @return array<string, list<string|Closure>> */
    public function rules(): array
    {
        return [
            'name' => ['bail', 'required', 'string', 'max:255', 'not_regex:/\x00/'],
            'phone' => ['bail', 'required', 'string', 'digits_between:10,15'],
            'email' => [
                'bail', 'required', 'string', 'email',
                function (string $attribute, string $value, Closure $fail): void {
                    if (User::whereRaw('LOWER(email) = ?', [$value])->exists()) {
                        $fail(self::EMAIL_TAKEN);
                    }
                },
            ],
            // Bcrypt accepts at most 72 bytes and cannot hash null bytes.
            'password' => ['bail', 'required', 'string', 'min:8', 'regex:/\A[^\x00]{1,72}\z/'],
            'role' => ['missing'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Masukkan nama lengkap.',
            'name.max' => 'Nama maksimal 255 karakter.',
            'name.not_regex' => 'Masukkan nama yang valid.',
            'phone.required' => 'Masukkan nomor telepon.',
            'phone.digits_between' => 'Gunakan 10–15 digit tanpa spasi.',
            'email.required' => 'Masukkan email.',
            'email.email' => 'Masukkan alamat email yang valid.',
            'password.required' => 'Masukkan kata sandi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Gunakan kata sandi yang valid, maksimal 72 byte.',
            'role.missing' => 'Peran akun tidak dapat dipilih saat mendaftar.',
            'string' => 'Isian harus berupa teks.',
        ];
    }
}
