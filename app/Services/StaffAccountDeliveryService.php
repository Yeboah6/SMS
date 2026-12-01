<?php

namespace App\Services;

use App\Models\Staff;
use App\Notifications\StaffAccountCreatedSmsNotification;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class StaffAccountDeliveryService
{
    public function __construct(
        private TwilioSmsGateway $smsGateway,
    ) {}

    /**
     * @return array{
     *     smsQueued: bool,
     *     errors: array<string, string>
     * }
     */
    public function deliver(Staff $staff): array
    {
        $staff->loadMissing('user.internalStaffAccount');
        $smsQueued = false;
        $errors = [];

        if (! $this->smsGateway->isConfigured()) {
            $errors['sms_delivery'] = 'The staff account was created, but its details were not sent by SMS because SMS delivery is not configured.';

            return compact('smsQueued', 'errors');
        }

        if ($staff->status !== 'active') {
            $errors['sms_delivery'] = 'The staff account was created, but its details were not sent by SMS because the staff profile is inactive.';

            return compact('smsQueued', 'errors');
        }

        if (! filled($staff->phone)) {
            $errors['sms_delivery'] = 'The staff account was created, but its details were not sent by SMS because no mobile number is recorded.';

            return compact('smsQueued', 'errors');
        }

        if (! $staff->user || ! $staff->user->internalStaffAccount) {
            $errors['sms_delivery'] = 'The staff account was created, but its internal sign-in identity could not be loaded for SMS delivery.';

            return compact('smsQueued', 'errors');
        }

        try {
            $staff->user->notify(new StaffAccountCreatedSmsNotification(
                $staff->user->internalStaffAccount->internal_email,
            ));
            $smsQueued = true;
        } catch (ConnectionException|RequestException|RuntimeException $exception) {
            Log::error('Staff account SMS notification could not be queued.', [
                'staff_id' => $staff->id,
                'user_id' => $staff->user->id,
                'exception' => $exception->getMessage(),
            ]);
            $errors['sms_delivery'] = 'The staff account was created, but its details could not be sent by SMS. Please retry or share the internal address securely.';
        }

        return compact('smsQueued', 'errors');
    }
}
