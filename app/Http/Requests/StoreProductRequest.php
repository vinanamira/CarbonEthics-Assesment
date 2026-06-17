<?php

namespace App\Http\Requests;

use App\Models\Product;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price'       => ['required', 'numeric', 'min:0', 'max:99999999999.99'],
            'status'      => ['nullable', Rule::in([Product::STATUS_ACTIVE, Product::STATUS_INACTIVE])],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama produk wajib diisi.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.numeric'  => 'Harga harus berupa angka.',
            'price.min'      => 'Harga tidak boleh kurang dari 0.',
            'price.max'      => 'Harga melebihi batas maksimum yang diizinkan.',
            'status.in'      => 'Status harus salah satu dari: active, inactive.',
        ];
    }

    public function validated($key = null, $default = null): array
    {
        $data = parent::validated();
        $data['status'] = $data['status'] ?? Product::STATUS_ACTIVE;

        return $data;
    }
}
