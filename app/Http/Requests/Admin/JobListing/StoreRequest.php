<?php

namespace App\Http\Requests\Admin\JobListing;

use App\Models\JobListing;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', 'max:80'],
            'location' => ['required', 'string', 'max:120'],
            'employment_type' => ['required', Rule::in(array_keys(JobListing::EMPLOYMENT_TYPES))],
            'salary' => ['nullable', 'string', 'max:120'],
            'summary' => ['required', 'string', 'max:300'],
            'description' => ['required', 'string', 'max:20000'],
            'requirements' => ['nullable', 'string', 'max:10000'],
            'closes_on' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(JobListing::STATUSES))],
        ];
    }
}
