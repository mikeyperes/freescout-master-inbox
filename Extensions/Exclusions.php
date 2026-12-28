<?php

namespace Modules\MasterInbox\Extensions;

/** Narrow a scoped list without changing direct Core or module ticket resolution. */
class Exclusions
{
    /** Validate names and restrict exceptions to registered extension folders. */
    public function definitions(array $context, array $folders)
    {
        $items = \Eventy::filter('masterinbox.exclusions', [], $context);
        foreach ($items as $key => $item) {
            abort_unless(preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key) && is_callable($item['apply'] ?? null), 500);
            if (isset($item['except_folder'])) {
                $exception = $item['except_folder'];
                abort_unless(is_string($exception) && isset($folders[$exception])
                    && !preg_match('/^(?:saved_[0-9]+|waiting_us|waiting_customer)$/D', $exception), 500);
            }
        }
        return $items;
    }

    /** Each callback receives only its own nested AND group, even when it begins with OR. */
    public function apply($query, array $definitions, array $context, $folder = null)
    {
        foreach ($definitions as $item) {
            if ($folder !== null && ($item['except_folder'] ?? null) === $folder) {
                continue;
            }
            $query->where(function ($group) use ($item, $context) {
                $item['apply']($group, $context);
            });
        }
    }
}
