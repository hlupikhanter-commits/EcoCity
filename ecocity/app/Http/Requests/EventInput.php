<?php

namespace App\Http\Requests;

class EventInput extends Input
{
    public function rules(): array
    {
        $date = 'required|date_format:Y-m-d\\TH:i';

        return ['name' => 'required|string|min:5|max:150', 'direction_id' => 'required|integer|exists:directions,id', 'description' => 'required|string|min:50|max:10000', 'address' => 'required|string|max:255', 'capacity' => 'required|integer|between:'.cfg('min_team_size').',1000', 'starts' => $date, 'ends' => $date.'|after:starts', 'opens' => $date, 'closes' => $date.'|after_or_equal:opens|before_or_equal:starts', 'image' => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:min_width=800,min_height=450,max_width=9000,max_height=9000', 'remove' => 'sometimes|boolean', 'version' => ($this->route('id') ? 'required' : 'nullable').'|integer|min:1'];
    }

    public function after(): array
    {
        return [function ($v) {
            if (! $v->errors()->any() && utcdate($this->starts)->diffInMinutes(utcdate($this->ends)) > 720) {
                $v->errors()->add('ends', 'Максимальная продолжительность — 12 часов.');
            }
        }];
    }

    public function eventData()
    {
        $data = $this->safe()->except(['image', 'remove', 'version']);
        foreach (['starts', 'ends', 'opens', 'closes'] as $key) {
            $data[$key] = utcdate($data[$key])->toDateTimeString();
        }

        return $data;
    }
}
