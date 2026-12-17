<?php

namespace App\Http\Requests;

class BookingInput extends Input
{
    public function rules(): array
    {
        return $this->is('*/attendance') ? ['present' => 'sometimes|array', 'present.*' => 'integer|distinct'] : ['reason' => 'required|string|max:2000'];
    }
}
