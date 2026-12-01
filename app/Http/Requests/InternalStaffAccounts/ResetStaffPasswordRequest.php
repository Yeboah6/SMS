<?php

namespace App\Http\Requests\InternalStaffAccounts;

use Illuminate\Foundation\Http\FormRequest;

class ResetStaffPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('staff.internal_accounts.manage') ?? false;
    }

    public function rules(): array
    {
        return [];
    }
}
