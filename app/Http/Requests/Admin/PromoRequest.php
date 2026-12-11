<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PromoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true;
    }

    public function rules(): array
    {
        // Saat tambah promo banner wajib diunggah; saat edit boleh dikosongkan (pakai banner lama).
        $gambar = $this->isMethod('POST') ? 'required' : 'nullable';

        return [
            'judul' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'gambar' => [$gambar, 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'is_aktif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'gambar.required' => 'Banner promo wajib diunggah.',
            'gambar.image' => 'File banner harus berupa gambar.',
            'gambar.mimes' => 'Format banner harus jpg, png, atau webp.',
            'gambar.max' => 'Ukuran banner maksimal 2 MB.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'judul' => 'judul promo',
            'gambar' => 'banner',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_selesai' => 'tanggal selesai',
        ];
    }
}