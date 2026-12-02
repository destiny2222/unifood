<?php

namespace App\Http\Requests;

use App\Models\JobListing;
use App\Traits\Recaptcha;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreJobApplicationRequest extends FormRequest
{
    use Recaptcha;

    /**
     * Errors go to their own bag so they show beside the application form only.
     */
    protected $errorBag = 'application';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * "website" is a hidden honeypot field: people never fill it, simple bots do.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => [
                'required', 'email:rfc', 'max:255',
                Rule::unique('job_applications', 'email')->where('job_listing_id', $this->jobListing()->id),
            ],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\s-]{6,30}$/'],
            'cover_letter' => ['nullable', 'string', 'max:5000'],
            'resume' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'website' => ['prohibited'],
        ];
    }

    /**
     * Refuse applications for jobs that are filled or past their closing date, and check reCAPTCHA.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $this->jobListing()->isAcceptingApplications()) {
                    $validator->errors()->add('job', 'This position is no longer accepting applications.');

                    return;
                }

                if (blank($this->input('g-recaptcha-response')) || $this->validateRecaptcha($this) !== true) {
                    $validator->errors()->add('g-recaptcha-response', 'Please confirm you are not a robot.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'You have already applied for this position with this email address.',
            'phone.regex' => 'Enter a valid phone number.',
            'resume.required' => 'Attach your CV.',
            'resume.mimes' => 'Your CV must be a PDF or Word document.',
            'resume.max' => 'Your CV must be 5 MB or smaller.',
            'website.prohibited' => 'Your application could not be sent.',
        ];
    }

    public function jobListing(): JobListing
    {
        return $this->route('jobListing');
    }
}
