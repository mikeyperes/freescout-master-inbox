<?php

namespace Modules\MasterInbox\Extensions;

/** Normalize extension output to plain text or a list of theme-safe badges. */
class ColumnValue
{
    /** Allow only existing tone names. Blade escapes every label and text value. */
    public static function normalize($value)
    {
        if (!is_array($value)) {
            return is_scalar($value) ? (string)$value : '';
        }
        $badges = [];
        foreach ($value as $item) {
            if (!is_array($item) || !is_string($item['label'] ?? null) || trim($item['label']) === '') {
                continue;
            }
            $tone = $item['tone'] ?? '';
            $class = is_string($tone) && preg_match('/^(?:--)?(mi-tone-(?:[1-9]|1[0-2]))$/D', $tone, $match) ? $match[1] : '';
            $badges[] = ['label' => $item['label'], 'class' => $class];
        }
        return $badges;
    }
}
