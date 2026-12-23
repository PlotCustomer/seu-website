<?php

namespace App\Http\Requests;

use App\Support\ContentTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContentRequest extends FormRequest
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
        $type = $this->input('type');

        return array_merge([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::in(ContentTypes::all())],
            'summary' => ['nullable', 'string', 'max:2000'],
        ], self::detailRules(is_string($type) ? $type : null));
    }

    /**
     * @return array<string, mixed>
     */
    public static function detailRules(?string $type): array
    {
        return match ($type) {
            ContentTypes::MARK_SHEET => [
                'student_name' => ['required', 'string', 'max:255'],
                'student_number' => ['required', 'string', 'max:50'],
                'programme' => ['required', 'string', 'max:255'],
                'course' => ['required', 'string', 'max:255'],
                'unit_code' => ['required', 'string', 'max:50'],
                'unit_title' => ['nullable', 'string', 'max:255'],
                'marks' => ['required', 'numeric', 'min:0', 'max:100'],
                'grade' => ['required', 'string', 'max:10'],
                'semester' => ['required', 'string', 'max:50'],
                'academic_year' => ['required', 'string', 'max:20'],
                'remarks' => ['nullable', 'string', 'max:2000'],
            ],
            ContentTypes::PRESS_RELEASE => [
                'headline' => ['required', 'string', 'max:255'],
                'body' => ['required', 'string', 'max:10000'],
                'release_date' => ['nullable', 'date'],
                'location' => ['nullable', 'string', 'max:255'],
                'contact_name' => ['nullable', 'string', 'max:255'],
                'contact_email' => ['nullable', 'email', 'max:255'],
            ],
            ContentTypes::PROFILE => [
                'full_name' => ['required', 'string', 'max:255'],
                'position' => ['required', 'string', 'max:255'],
                'department' => ['nullable', 'string', 'max:255'],
                'biography' => ['required', 'string', 'max:5000'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:50'],
            ],
            default => [],
        };
    }
}
