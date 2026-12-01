<?php

namespace App\Http\Requests;

use App\Models\InternalStaffAccount;
use App\Models\SchoolSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateSchoolProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('internal_email_domain')) {
            $this->merge(['internal_email_domain' => Str::lower($this->string('internal_email_domain')->trim()->toString())]);
        }
    }

    public function authorize(): bool
    {
        return $this->user()?->can('settings.update') ?? false;
    }

    public function rules(): array
    {
        return [
            'school_name' => ['required', 'string', 'max:255'],
            'motto' => ['nullable', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'website' => ['nullable', 'url', 'max:255'],
            'internal_email_domain' => [
                'nullable',
                'string',
                'max:190',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?)(?:\\.(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?))*$/i',
            ],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'remove_logo' => ['sometimes', 'boolean'],
            'login_background' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=6000,max_height=6000'],
            'remove_login_background' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $school = SchoolSetting::query()->where('singleton_key', 'primary')->first();

                if (
                    $school
                    && InternalStaffAccount::query()->where('school_id', $school->id)->exists()
                    && $this->input('internal_email_domain') !== $school->internal_email_domain
                ) {
                    $validator->errors()->add(
                        'internal_email_domain',
                        'The internal email domain cannot be changed after staff accounts have been generated.',
                    );
                }
            },
        ];
    }
}
