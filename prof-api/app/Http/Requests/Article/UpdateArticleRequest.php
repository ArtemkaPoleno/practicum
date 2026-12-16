<?php

namespace App\Http\Requests\Article;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateArticleRequest extends FormRequest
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
            'title' => 'sometimes|required|string|max:255',
            'short_text' => 'sometimes|required|string|max:500',
            'full_text' => 'sometimes|required|string',
            'image_url' => 'sometimes|nullable|url|max:500',
            'type' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::in(['news', 'promotion', 'instruction', 'update']),
            ],
            'is_published' => 'sometimes|boolean',
            'published_at' => 'sometimes|nullable|date',
        ];
    }

    /**
     * Кастомные сообщения об ошибках валидации.
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Заголовок обязателен для заполнения.',
            'title.max' => 'Заголовок не должен превышать 255 символов.',
            'short_text.required' => 'Краткий текст обязателен для заполнения.',
            'short_text.max' => 'Краткий текст не должен превышать 500 символов.',
            'full_text.required' => 'Полный текст новости обязателен.',
            'image_url.url' => 'Ссылка на изображение должна быть валидным URL-адресом.',
            'type.in' => 'Выбран некорректный тип новости.',
            'published_at.date' => 'Дата публикации должна быть корректным форматом даты.',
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
