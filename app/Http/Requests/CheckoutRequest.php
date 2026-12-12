<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'item_ids' => ['required', 'array', 'min:1'],
            'item_ids.*' => ['integer', 'distinct'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'item_ids.required' => 'Pilih minimal satu barang yang ingin disewa.',
            'item_ids.array' => 'Barang yang dipilih tidak valid.',
            'item_ids.min' => 'Pilih minimal satu barang yang ingin disewa.',
            'item_ids.*.integer' => 'Barang yang dipilih tidak valid.',
            'item_ids.*.distinct' => 'Barang yang dipilih tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'item_ids' => 'barang',
            'catatan' => 'catatan',
        ];
    }
}
