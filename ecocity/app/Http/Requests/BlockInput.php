<?php

namespace App\Http\Requests;

class BlockInput extends Input
{
    public function rules(): array
    {
        return ['block' => 'required|boolean', 'reason' => 'exclude_unless:block,1|required|string|max:1000'];
    }
}
