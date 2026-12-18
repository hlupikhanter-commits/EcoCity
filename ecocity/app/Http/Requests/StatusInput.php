<?php

namespace App\Http\Requests;

use App\Enums\Phase;
use Illuminate\Validation\Rule;

class StatusInput extends Input
{
    public function rules(): array
    {
        return ['status' => ['required', Rule::enum(Phase::class)], 'reason' => 'exclude_unless:status,cancelled|required|string|min:10|max:2000', 'comment' => 'nullable|string|max:2000'];
    }
}
