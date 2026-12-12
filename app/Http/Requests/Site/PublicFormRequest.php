<?php

namespace App\Http\Requests\Site;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Validation\Validator;

/** A form anyone on the internet can submit: adds a honeypot and a minimum fill time. */
abstract class PublicFormRequest extends FormRequest
{
    private const int MINIMUM_SECONDS = 3;

    /** @return array<int, callable(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->filled('website') || $this->secondsSinceOpened() < self::MINIMUM_SECONDS) {
                $validator->errors()->add('form', __('messages.enquiry.rejected'));
            }
        }];
    }

    private function secondsSinceOpened(): int
    {
        try {
            $opened = (int) Crypt::decryptString((string) $this->input('started'));
        } catch (DecryptException) {
            return 0;
        }

        return now()->getTimestamp() - $opened;
    }
}
