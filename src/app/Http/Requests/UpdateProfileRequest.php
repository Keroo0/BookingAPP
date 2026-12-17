<?php

namespace App\Http\Requests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class UpdateProfileRequest extends FormRequest
{
    public const EMAIL_TAKEN = 'Email sudah terdaftar.';

    protected function prepareForValidation(): void
    {
        $email = $this->input('email');

        if (is_string($email)) {
            $this->merge(['email' => Str::lower(trim($email))]);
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
                    $taken = User::whereRaw('LOWER(email) = ?', [$value])
                        ->whereKeyNot($this->user()->id)
                        ->exists();

                    if ($taken) {
                        $fail(self::EMAIL_TAKEN);
                    }
                },
            ],
            'role' => ['missing'],
            'id' => ['missing'],
            'user_id' => ['missing'],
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
            'role.missing' => 'Peran akun tidak dapat diubah dari profil.',
            'id.missing' => 'Profil yang dapat diubah hanya milik akun sendiri.',
            'user_id.missing' => 'Profil yang dapat diubah hanya milik akun sendiri.',
            'string' => 'Isian harus berupa teks.',
        ];
    }
}
