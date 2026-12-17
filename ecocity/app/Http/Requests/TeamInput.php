<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class TeamInput extends Input
{
    public function authorize()
    {
        return match ($this->route('op')) {
            'transfer','approved','rejected' => Gate::allows('captain', (int) $this->route('id')),
            'exclude' => Gate::allows('admin') || Gate::allows('captain', (int) $this->route('id')),
            default => Gate::allows('member')
        };
    }

    public function rules(): array
    {
        return match ($this->route('op')) {
            'transfer' => ['current_password' => 'required|string|current_password'],
            'rejected' => ['comment' => 'nullable|string|max:1000'],
            null => ['name' => ['required', 'string', 'min:3', 'max:50', Rule::unique('teams', 'active_name')->ignore((int) $this->route('id'))], 'description' => 'nullable|string|max:2000'],
            default => []
        };
    }
}
