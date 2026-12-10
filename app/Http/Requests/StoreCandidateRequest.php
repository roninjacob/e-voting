<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreCandidateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->isElectionManager() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:150'],
            'party' => ['nullable', 'string', 'max:100'],
            'platform' => ['nullable', 'string'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_photo' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'photo.uploaded' => 'The server did not receive the photo. Refresh the page and select it again; the image will be converted automatically before upload.',
            'photo.max' => 'The photo could not be resized correctly. Select it again so it can be optimized automatically before upload.',
            'photo.mimes' => 'This image could not be converted. Try a JPG, PNG, GIF, WebP, or another image that opens in your browser.',
            'photo.image' => 'Please select a valid image file.',
        ];
    }
}
