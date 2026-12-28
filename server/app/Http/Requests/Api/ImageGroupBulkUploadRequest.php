<?php

namespace App\Http\Requests\Api;

use App\Http\Requests\Api\BaseApiRequest;
use App\Support\ValidationLimits;

class ImageGroupBulkUploadRequest extends BaseApiRequest
{
    /**
     * Prepare the data for validation.
     *
     * @return void
     */
    protected function prepareForValidation(): void
    {
        // images配列からnull要素を除外
        // ファイルを含む $this->images を merge すると、入力値がファイルを上書きしたとみなされて失敗するため、入力値だけを対象にする
        $images = $this->input('images');

        if (is_array($images)) {
            $this->merge([
                'images' => array_filter($images, fn($image) => $image !== null),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'images' => 'array|min:1|max:20|required',
            'images.*' => 'file|image|mimes:jpeg,png,gif,webp|max:' . ValidationLimits::IMAGE_MAX_KB . '|required',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages()
    {
        return [
            'images.array' => __('validation.array', ['attribute' => 'images']),
            'images.min' => __('validation.min.array', ['attribute' => 'images', 'min' => 1]),
            'images.max' => __('validation.max.array', ['attribute' => 'images', 'max' => 20]),
            'images.required' => __('validation.required', ['attribute' => 'images']),
            'images.*.file' => __('validation.file', ['attribute' => 'images.*']),
            'images.*.image' => __('validation.image', ['attribute' => 'images.*']),
            'images.*.mimes' => __('validation.mimes', ['attribute' => 'images.*', 'values' => 'jpeg,png,gif,webp']),
            'images.*.max' => __('validation.max.file', ['attribute' => 'images.*', 'max' => ValidationLimits::IMAGE_MAX_KB]),
            'images.*.required' => __('validation.required', ['attribute' => 'images.*']),
        ];
    }

    /**
     * Get the operation key for error handling.
     *
     * @return string
     */
    protected function getOperationKey(): string
    {
        return __('operations.image.bulk_upload');
    }
}
