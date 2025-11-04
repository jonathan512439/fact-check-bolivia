<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreNewsRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'source_id' => ['required','integer','exists:news_sources,id'],
            'titulo'    => ['required','string','min:5'],
            'texto'     => ['required','string','min:20'],
            'enlace'    => ['nullable','url','max:2048'],
            'published_at' => ['nullable','date'],
        ];
    }
}
