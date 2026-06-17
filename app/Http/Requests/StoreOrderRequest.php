<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_name'      => ['required', 'string', 'max:255'],
            'customer_email'     => ['required', 'string', 'email', 'max:255'],
            'items'              => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'min:1', 'exists:products,id'],
            'items.*.qty'        => ['required', 'integer', 'min:1', 'max:10000'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_name.required'      => 'Nama customer wajib diisi.',
            'customer_email.required'     => 'Email customer wajib diisi.',
            'customer_email.email'        => 'Format email customer tidak valid.',
            'items.required'              => 'Order harus berisi minimal 1 item.',
            'items.array'                 => 'Items harus berupa array.',
            'items.min'                   => 'Order harus berisi minimal 1 item.',
            'items.max'                   => 'Order tidak boleh berisi lebih dari 100 item.',
            'items.*.product_id.required' => 'product_id wajib diisi pada setiap item.',
            'items.*.product_id.integer'  => 'product_id harus berupa angka.',
            'items.*.product_id.exists'   => 'Produk yang dipilih tidak ditemukan.',
            'items.*.qty.required'        => 'qty wajib diisi pada setiap item.',
            'items.*.qty.min'             => 'qty minimal 1.',
            'items.*.qty.max'             => 'qty melebihi batas maksimum (10.000).',
        ];
    }
}
