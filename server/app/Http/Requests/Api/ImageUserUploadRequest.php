<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\BaseRequest;
use App\Support\ValidationLimits;

class ImageUserUploadRequest extends BaseRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'image' => 'required|file|image|mimes:jpeg,png,gif,webp|max:' . ValidationLimits::IMAGE_MAX_KB,
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'image.required' => __('validation.required', ['attribute' => 'image']),
            'image.file' => __('validation.file', ['attribute' => 'image']),
            'image.image' => __('validation.image', ['attribute' => 'image']),
            'image.mimes' => __('validation.mimes', ['attribute' => 'image', 'values' => 'jpeg,png,gif,webp']),
            'image.max' => __('validation.max.file', ['attribute' => 'image', 'max' => ValidationLimits::IMAGE_MAX_KB]),
        ];
    }

    /**
     * Get the operation key for error handling.
     */
    protected function getOperationKey(): string
    {
        return __('operations.image.upload');
    }
}
