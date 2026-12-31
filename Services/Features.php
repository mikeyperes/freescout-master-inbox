<?php

namespace Modules\MasterInbox\Services;

use App\Option;

/** Own the inbox's switches, with each new feature initially off. */
class Features
{
    const LANDING = 'masterinbox_landing';
    const PARTS = [
        'entry' => 'Inbox in mailbox sidebars and dashboard cards',
        'shortcuts' => 'Keyboard shortcuts',
        'preview' => 'Tickets beside the list',
        'refresh' => 'Automatic refresh and viewers',
        'snooze' => 'Personal snooze',
        'bulk' => 'Bulk actions',
        'filters' => 'Assignee, age and date filters',
        'views' => 'Saved views and waiting folders',
    ];

    /** Keep existing installations on their dashboard until activated. */
    public static function landing()
    {
        return self::enabled('landing');
    }

    /** Resolve a switch through FreeScout's request cache. */
    public static function enabled($key)
    {
        return (string) Option::get('masterinbox_'.$key, '0') === '1';
    }

    /** Bound polling to a minimum of 15 seconds, with a 30-second default. */
    public static function interval()
    {
        return max(15, min(3600, (int)Option::get('masterinbox_interval', '30')));
    }

    /** Accept older settings forms without resetting newer switches. */
    public static function save(array $values)
    {
        $interval = $values['interval'] ?? null;
        if ($interval !== null) {
            abort_unless(is_string($interval) && ctype_digit($interval) && $interval >= 15 && $interval <= 3600, 422);
        }
        $values = array_intersect_key($values, ['landing' => true] + self::PARTS);
        abort_unless(isset($values['landing']), 422);
        foreach ($values as $value) {
            abort_unless(in_array($value, ['0', '1'], true), 422);
        }
        if ($interval !== null) {
            $values['interval'] = $interval;
        }
        foreach ($values as $key => $value) {
            $name = 'masterinbox_'.$key;
            Option::set($name, $value);
            unset(Option::$cache[$name]);
        }
    }

    /** Keep the public landing setter available to existing integrations. */
    public static function setLanding($value)
    {
        self::save(['landing' => $value]);
    }
}
