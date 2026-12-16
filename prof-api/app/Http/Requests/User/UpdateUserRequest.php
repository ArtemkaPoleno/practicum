<?php

namespace App\Http\Requests\User;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateUserRequest extends FormRequest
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
            'surname'              => 'string|max:255',
            'name'                 => 'string|max:255',
            'patronymic'           => 'string|max:255',
            'password'             => 'string|min:6',
            
            // Профиль водителя
            'license_number'       => ['nullable', 'string', 'regex:/^\d{2} \d{2} \d{6}$/'],
            'license_date'         => 'nullable|date',
            'license_categories'   => 'nullable|array',
            'license_categories.*' => 'string|in:A,B,C,D,BE,CE,DE,трамвай,троллейбус',
            'has_loaders'          => 'boolean',
            'loaders_count'        => 'required_if:has_loaders,true|integer|min:0',
            
            // Роли
            'roles'                => 'array',
            'roles.*'              => 'string|exists:roles,name',
        ];
    }

    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            // Ошибки для Фамилии
            'surname.string'   => 'Фамилия должна быть текстовой строкой.',
            'surname.max'      => 'Максимальная длина фамилии — 255 символов.',

            // Ошибки для Имени
            'name.string'   => 'Имя должно быть текстовой строкой.',
            'name.max'      => 'Максимальная длина имени — 255 символов.',

            // Ошибки для Отчества
            'patronymic.string' => 'Отчество должно быть текстовой строкой.',
            'patronymic.max'    => 'Максимальная длина отчества — 255 символов.',

            // Ошибки для Пароля
            'password.min'      => 'Пароль должен быть не менее 6 символов.',

            // Ошибки для Водительских прав
            'license_number.regex' => 'Номер прав должен соответствовать паттерну "55 55 555555".',
            'license_number.string'=> 'Номер прав должен быть текстовой строкой.',
            'license_date.date'    => 'Укажите корректную дату выдачи прав.',
            
            // Ошибки для Категорий
            'license_categories.array' => 'Категории прав должны быть переданы массивом.',
            'license_categories.*.in'  => 'Выбрана недопустимая категория прав.',

            // Ошибки для Грузчиков
            'has_loaders.boolean'  => 'Поле "Есть свои грузчики" должно быть логического типа (true/false).',
            'loaders_count.required_if' => 'Необходимо указать количество грузчиков, если выбран данный флаг.',
            'loaders_count.integer'     => 'Количество грузчиков должно быть целым числом.',
            'loaders_count.min'         => 'Количество грузчиков не может быть отрицательным.',

            // Ошибки для Ролей
            'roles.array'    => 'Переданные роли должны быть массивом.',
            'roles.*.string' => 'Название роли должно быть строкой.',
            'roles.*.exists' => 'Указанная роль не существует в системе.',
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
