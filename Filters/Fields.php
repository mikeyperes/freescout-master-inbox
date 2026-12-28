<?php

namespace Modules\MasterInbox\Filters;

use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Features;

/** Define date and assignment filters shared by current and saved searches. */
class Fields
{
    /** Offer only staff from mailboxes in the effective person's scope. */
    public function append(array $fields, array $context)
    {
        if (!Features::enabled('filters')) {
            return $fields;
        }
        $options = ['unassigned' => __('Unassigned')];
        foreach (app(Access::class)->staff($context['mailboxes']->pluck('id')) as $person) {
            $options[$person->id] = $person->getFullName();
        }
        $fields['assignee'] = ['label' => __('Assignee'), 'options' => $options, 'apply' => [$this, 'assigned']];
        $fields['age'] = ['label' => __('Minimum age (days)'), 'type' => 'number', 'apply' => [$this, 'age']];
        $fields['from'] = ['label' => __('Created from'), 'type' => 'date', 'apply' => [$this, 'from']];
        $fields['through'] = ['label' => __('Created through'), 'type' => 'date', 'apply' => [$this, 'through']];
        return $fields;
    }

    /** Reject impossible calendar dates and reversed ranges before executing any query. */
    public function validate(array $values)
    {
        if (isset($values['age'])) {
            abort_unless(preg_match('/^[1-9][0-9]{0,4}$/D', $values['age']), 422);
        }
        foreach (['from', 'through'] as $key) {
            if (isset($values[$key])) {
                abort_unless(preg_match('/^\d{4}-\d{2}-\d{2}$/D', $values[$key]), 422);
                $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $values[$key]);
                abort_unless($date && $date->format('Y-m-d') === $values[$key] && (int)$date->format('Y') >= 1000, 422);
            }
        }
        abort_if(isset($values['from'], $values['through']) && $values['from'] > $values['through'], 422);
    }

    /** Match the ticket's primary owner, including unassigned tickets. */
    public function assigned($group, $value)
    {
        if ($value === 'unassigned') {
            $group->whereNull('conversations.user_id');
        } else {
            $group->where('conversations.user_id', $value);
        }
    }

    /** Age advances relative to the instant the folder is opened. */
    public function age($group, $days)
    {
        $group->where('conversations.created_at', '<=', now()->subDays((int)$days));
    }

    /** Include midnight at the beginning of the first local calendar date. */
    public function from($group, $value, $context)
    {
        $group->where('conversations.created_at', '>=', $this->boundary($value, $context, false));
    }

    /** Stop before the next local midnight, even on daylight saving transitions. */
    public function through($group, $value, $context)
    {
        $group->where('conversations.created_at', '<', $this->boundary($value, $context, true));
    }

    /** Convert a local calendar boundary into FreeScout's storage timezone. */
    private function boundary($value, $context, $next)
    {
        $zone = new \DateTimeZone($context['effective_user']->timezone ?: config('app.timezone'));
        $date = new \DateTimeImmutable($value, $zone);
        return ($next ? $date->modify('+1 day') : $date)->setTimezone(new \DateTimeZone(config('app.timezone')))->format('Y-m-d H:i:s');
    }
}
