<?php

namespace Modules\MasterInbox\Services;

use App\Option;

/** Store only the base module's landing preference. */
class Features
{
    const LANDING = 'masterinbox_landing';

    /** Keep existing installations on their dashboard until activated. */
    public static function landing()
    {
        return (string) Option::get(self::LANDING, '0') === '1';
    }

    /** Apply a switch immediately, including to subsequent reads in this process. */
    public static function setLanding($value)
    {
        abort_unless(in_array($value, ['0', '1'], true), 422);
        Option::set(self::LANDING, $value);
        unset(Option::$cache[self::LANDING]);
    }
}
