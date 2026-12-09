<?php

namespace App\Hashing;

use Illuminate\Hashing\BcryptHasher;

class CompatibleBcryptHasher extends BcryptHasher
{
    public function info($hashedValue)
    {
        // PHP reports external bcrypt variants as unknown. Normalize only the
        // metadata inspection; password_verify still receives the original hash.
        if (is_string($hashedValue) && preg_match('/\A\$2[ab]\$(0[4-9]|[12][0-9]|3[01])\$[.\/A-Za-z0-9]{53}\z/', $hashedValue)) {
            $hashedValue = '$2y$'.substr($hashedValue, 4);
        }

        return parent::info($hashedValue);
    }
}
