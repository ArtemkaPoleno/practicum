<?php

namespace App\Http\Requests\Vehicle;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class CreateVehicleRequest extends FormRequest
{
    /**
     * Разрешить выполнение запроса всем авторизованным пользователям.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Правила валидации.
     */
    public function rules(): array
    {
        return [
            'mode_transports_id' => 'required|exists:mode_transports,id',
            'mark' => 'required|string|max:255',
            'model' => 'required|string|max:255',
            'vin_or_body_number' => 'required|string|max:50|unique:vehicles,vin_or_body_number',
            'photo' => 'nullable|image|mimes:jpeg,png,jpg|max:2048', // Валидация файла фото
        ];
    }

    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            // Вид спецтехники
            'mode_transports_id.required' => 'Поле "Вид спецтехники" обязательно для заполнения.',
            'mode_transports_id.exists'    => 'Выбранный вид спецтехники не существует в системе.',

            // Марка
            'mark.required' => 'Поле "Марка" обязательно для заполнения.',
            'mark.string'   => 'Марка должна быть текстовой строкой.',
            'mark.max'      => 'Максимальная длина марки — 255 символов.',

            // Модель
            'model.required' => 'Поле "Модель" обязательно для заполнения.',
            'model.string'   => 'Модель должна быть текстовой строкой.',
            'model.max'      => 'Максимальная длина модели — 255 символов.',

            // VIN / Номер кузова
            'vin_or_body_number.required' => 'Поле "VIN/Номер кузова" обязательно для заполнения.',
            'vin_or_body_number.string'   => 'VIN/Номер кузова должен быть строкой.',
            'vin_or_body_number.max'      => 'Максимальная длина VIN/Номера кузова — 50 символов.',
            'vin_or_body_number.unique'   => 'Спецтехника с таким VIN/Номером кузова уже зарегистрирована.',

            // Фотография
            'photo.image' => 'Загруженный файл должен быть изображением.',
            'photo.mimes' => 'Допустимые форматы для фото: jpeg, png, jpg.',
            'photo.max'   => 'Максимальный размер фотографии — 2 МБ.',
        ];
    }

    /**
     * Принудительный возврат JSON при ошибке валидации.
     */
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json([
            'status' => 'error',
            'message' => 'Ошибка валидации',
            'errors' => $validator->errors(),
        ], 422));
    }
}
