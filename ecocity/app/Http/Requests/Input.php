<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class Input extends FormRequest
{
    protected function prepareForValidation(): void
    {
        foreach (['email', 'phone', 'team', 'name'] as $field) {
            if (is_string($s = $this->input($field))) {
                $this->merge([$field => match ($field) {
                    'email' => mb_strtolower(trim($s)),'phone' => phoneclean($s),default => Str::squish($s)
                }]);
            }
        }
    }

    public function identity($except = null): array
    {
        return ['name' => ['required', 'string', 'min:2', 'max:100', 'regex:/^\pL[\pL -]*$/u'], 'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($except)], 'phone' => ['required', 'string', 'regex:/^\+7[0-9]{10}$/', Rule::unique('users')->ignore($except)]];
    }

    public function messages(): array
    {
        return ['email.unique' => __('eco.email'), 'phone.unique' => 'Номер уже зарегистрирован.', 'phone.regex' => 'Введите номер в формате +7 (701) 123-45-67.', 'required' => 'Заполните поле.', 'required_if' => 'Заполните поле для выбранного варианта.', 'email' => 'Введите корректный email.', 'confirmed' => 'Пароли не совпадают.', 'current_password' => 'Неверный текущий пароль.', 'password.regex' => 'Укажите букву и цифру.', 'min' => 'Минимум :min.', 'max' => 'Максимум :max.', 'regex' => 'Проверьте формат.', 'unique' => 'Значение уже занято.', 'accepted' => 'Необходимо согласие.', 'in' => 'Выберите вариант из списка.', 'date_format' => 'Неверная дата.', 'after' => 'Значение должно быть позже :date.', 'before_or_equal' => 'Дата не должна быть позже :date.', 'different' => 'Новый пароль должен отличаться от текущего.', 'integer' => 'Укажите целое число.', 'after_or_equal' => 'Дата не может быть раньше начала регистрации.', 'between' => 'Укажите значение от :min до :max.', 'exists' => 'Выберите существующую запись.', 'image.max' => 'Файл не должен превышать 2 МБ.', 'dimensions' => 'Минимум 800 × 450.', 'mimes' => 'Допустимы JPEG, PNG, WebP.'];
    }

    public function rules(): array
    {
        return ['q' => 'nullable|string|max:255', 'from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d', 'status' => 'nullable|string|max:32', 'sort' => 'nullable|string', 'direction' => 'nullable|integer', 'actor' => 'nullable|integer', 'action' => 'nullable|string', 'entity' => 'nullable|string', 'event' => 'nullable|integer', 'team_filter' => 'nullable|string', 'blocked' => 'nullable|boolean', 'page' => 'nullable|integer|min:1'];
    }
}
