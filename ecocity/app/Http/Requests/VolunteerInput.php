<?php

namespace App\Http\Requests;

class VolunteerInput extends Input
{
    public function rules(): array
    {
        if ($this->is('applications/*')) {
            return ['decision' => 'required|in:approved,rejected', 'reason' => 'exclude_unless:decision,rejected|required|string|min:10|max:2000'];
        }
        if ($this->filled('website')) {
            return [];
        }

        return ['name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^\pL+(?:-\pL+)*(?: \pL+(?:-\pL+)*)+$/u'], 'format' => 'required|in:team,solo', 'team' => 'exclude_unless:format,team|required|string|max:50', 'direction_id' => 'required|integer|exists:directions,id', 'times' => 'required|array|min:1', 'times.*' => 'in:morning,evening,weekend', 'comment' => 'nullable|string|max:1000', 'consent' => 'accepted'] + $this->identity();
    }
}
