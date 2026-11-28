<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AllowedEmailDomain implements ValidationRule
{
    private const DOMAINS = [
        'gmail.com',
        'googlemail.com',
        'yahoo.com',
        'yahoo.co.uk',
        'yahoo.ca',
        'yahoo.com.au',
        'yahoo.co.in',
        'yahoo.co.jp',
        'yahoo.com.ph',
        'ymail.com',
        'hotmail.com',
        'hotmail.co.uk',
        'hotmail.fr',
        'hotmail.de',
        'outlook.com',
        'outlook.co.uk',
        'live.com',
        'live.co.uk',
        'msn.com',
        'icloud.com',
        'me.com',
        'mac.com',
        'aol.com',
        'proton.me',
        'protonmail.com',
        'zoho.com',
        'gmx.com',
        'gmx.net',
        'mail.com',
        'tuta.com',
        'tutanota.com',
        'yandex.com',
        'yandex.ru',
    ];

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! \is_string($value)) {
            return;
        }

        $separator = strrpos($value, '@');

        if ($separator === false) {
            return;
        }

        $domain = strtolower(substr($value, $separator + 1));

        if (! \in_array($domain, self::DOMAINS, true)) {
            $fail(str_replace(
                ':attribute',
                $attribute,
                'The :attribute must use an allowed email provider such as Gmail, Yahoo, Hotmail, Outlook, or iCloud.',
            ));
        }
    }
}
