<?php

namespace App\Http\Requests;

class AccountInput extends Input
{
    public function rules(): array
    {
        $p = ['password' => ['required', 'string', 'min:8', 'max:72', 'confirmed', 'regex:/^(?=.*\pL)(?=.*[0-9]).+$/u']];

        return match ($this->path()) {
            'login' => ['email' => 'required|email|max:255', 'password' => 'required|string', 'remember' => 'sometimes|boolean'],
            'register' => $this->identity() + $p,
            'profile' => $this->identity(auth()->id()),
            'profile/password' => $p + ['current_password' => 'required|string|current_password', 'password' => [...$p['password'], 'different:current_password']],
        };
    }
}
