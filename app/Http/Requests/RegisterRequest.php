<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'first_name' => 'required|string|max:30',
            'last_name' => 'required|string|max:30',
            'phone' => 'required|string|unique:users,phone',
            'email' => 'nullable|email|max:255|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'date_of_birth' => 'required|date',
            'profile_photo' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'id_photo' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'id_photo2' => 'required|image|mimes:jpg,jpeg,png|max:2048',
            'role' => 'required|in:owner,renter',
        ];
    }
}
