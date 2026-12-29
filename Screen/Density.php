<?php

namespace Modules\MasterInbox\Screen;

use App\Option;

/** Keep how close together each person wants the cards of the list. */
class Density
{
    /** From the closest to the widest. The style sheet lays each one out as mi-density-<name>. */
    const CHOICES = ['compact', 'regular', 'roomy'];
    const USUAL = 'regular';

    /** One setting per person, beside the shortcut preference in FreeScout's option store. */
    private function key()
    {
        return 'masterinbox_density_'.auth()->id();
    }

    /** The signed-in person's choice. A value this version does not know counts as none. */
    public function current()
    {
        $kept = Option::get($this->key(), self::USUAL);
        return in_array($kept, self::CHOICES, true) ? $kept : self::USUAL;
    }

    /** Save only a known choice, and only for the person who made it. */
    public function save($value)
    {
        abort_unless(in_array($value, self::CHOICES, true), 422);
        Option::set($this->key(), $value);
        unset(Option::$cache[$this->key()]);
    }
}
