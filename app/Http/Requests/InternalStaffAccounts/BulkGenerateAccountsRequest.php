<?php

namespace App\Http\Requests\InternalStaffAccounts;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BulkGenerateAccountsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('staff.internal_accounts.manage') ?? false;
    }

    public function rules(): array
    {
        return [
            'staff_ids' => ['required', 'array', 'min:1', 'max:200'],
            'staff_ids.*' => ['required', 'integer', Rule::exists('staff', 'id')->whereNotNull('user_id')],
        ];
    }
}
