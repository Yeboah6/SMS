<?php

namespace App\Http\Requests\InternalStaffAccounts;

use App\Models\InternalStaffAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInternalAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('staff.internal_accounts.manage') ?? false;
    }

    public function rules(): array
    {
        /** @var InternalStaffAccount $account */
        $account = $this->route('internalStaffAccount');
        $domain = preg_quote($account->school->internal_email_domain, '/');

        return [
            'internal_email' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:[.-][a-z0-9]+)*@'.$domain.'$/i',
                Rule::unique('internal_staff_accounts', 'internal_email')->ignore($account->id),
            ],
        ];
    }
}
