<?php

namespace App\Http\Requests;

use App\Models\Content;
use App\Support\ContentTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateContentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $content = $this->route('content');
        $type = $content instanceof Content ? $content->type : $this->input('type');

        return array_merge([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['sometimes', Rule::in(ContentTypes::all())],
            'summary' => ['nullable', 'string', 'max:2000'],
        ], StoreContentRequest::detailRules(is_string($type) ? $type : null));
    }
}
