<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class StoreLandRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return Auth::check();
    }

    /**
     * Shared validation rules for land creation (used by Controller and Livewire).
     *
     * @return array<string, list<string>>
     */
    public static function landRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'area_size' => ['required', 'numeric', 'min:1', 'max:9999999999.99'],
            'location' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * Shared Indonesian validation messages for land creation.
     *
     * @return array<string, string>
     */
    public static function landMessages(): array
    {
        return [
            'name.required' => 'Nama petak lahan wajib diisi.',
            'area_size.required' => 'Luas lahan wajib diisi.',
            'area_size.numeric' => 'Luas lahan harus berupa angka (m²).',
            'area_size.min' => 'Luas lahan minimal 1 m².',
            'area_size.max' => 'Luas lahan melebihi batas maksimum yang diizinkan.',
            'location.required' => 'Lokasi lahan wajib diisi.',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return self::landRules();
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return self::landMessages();
    }
}
