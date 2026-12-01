<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class UpdatePegawaiRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->role === UserRole::Kepsek;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var User $pegawai */
        $pegawai = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'nuptk' => ['required', 'string', 'max:32', Rule::unique('users', 'nuptk')->ignore($pegawai->id)],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pegawai->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['nullable', 'string', Password::defaults()],
        ];
    }

    /**
     * Configure the validator instance to prevent self-demotion.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            /** @var User $pegawai */
            $pegawai = $this->route('user');

            if ($this->user()?->is($pegawai) && $this->input('role') !== UserRole::Kepsek->value) {
                $validator->errors()->add('role', 'Anda tidak dapat mengubah peran akun Anda sendiri.');
            }
        });
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nama',
            'nuptk' => 'NUPTK',
            'email' => 'email',
            'role' => 'peran',
            'password' => 'kata sandi',
        ];
    }
}
