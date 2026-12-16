<?php

namespace App\Http\Requests\DriverLine;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class ToggleLineRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'is_online' => 'required|boolean',
            // vehicle_id обязателен, ТОЛЬКО если is_online равен true. 
            // Также проверяем, что такая машина реально есть в твоей таблице vehicles
            'vehicle_id' => 'required_if:is_online,true|exists:vehicles,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ];
    }
    public function messages(): array
    {
        return [
            'is_online.required' => 'Поле статуса обязательно.',
            'vehicle_id.required_if' => 'Вы должны выбрать автомобиль, чтобы выйти на линию.',
            'vehicle_id.exists' => 'Выбранный автомобиль не найден в системе.'
        ];
    }
}
