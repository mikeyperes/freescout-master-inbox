<?php

namespace Modules\MasterInbox\Screen;

use App\User;
use Modules\MasterInbox\Extensions\ColumnValue;
use Modules\MasterInbox\Refresh\Presenter;

/** What one ticket's card and the reading pane say about it: who, when, in which state, and what other modules add. */
class Card
{
    /** A text longer than this gets a line of its own instead of a chip. */
    const CHIP_TEXT = 32;

    /** A text as one line. Newsletters pad theirs with invisible characters, which would leave a wide gap. */
    public static function line($text)
    {
        return trim(preg_replace('/[\s\x{00A0}\x{00AD}\x{034F}\x{200B}-\x{200F}\x{2060}\x{2800}\x{FEFF}]+/u', ' ', mb_substr((string)$text, 0, 400)));
    }

    /** Up to two letters that stand for a person or company when there is no picture. */
    public static function initials($name)
    {
        // Only words that begin with a letter or digit count, so "Accounts, Lakeshore" is AL and an address is its first letter.
        preg_match_all('/(?<![\p{L}\p{N}])[\p{L}\p{N}]/u', strtok((string)$name, '@') ?: '', $letters);
        $letters = $letters[0];
        return mb_strtoupper(($letters[0] ?? '?').(count($letters) > 1 ? end($letters) : ''));
    }

    /** The customer as the card shows them. The color comes from their ID, so it stays the same on every page. */
    public static function customer($ticket)
    {
        $person = $ticket->customer;
        $name = trim($person ? $person->getFullName(true) : '') ?: (string)$ticket->customer_email;
        return [
            'name' => $name, 'initials' => self::initials($name), 'tone' => Presenter::tone((int)$ticket->customer_id),
            'photo' => $person && $person->photo_url ? $person->getPhotoUrl() : null,
        ];
    }

    /** A short time in the reader's own time zone: minutes, hours, yesterday, a day of this year, or a full date. */
    public static function when($date)
    {
        return self::ago($date, now());
    }

    /** The same, seen from a given moment. */
    public static function ago($date, $now)
    {
        if (!$date) {
            return '';
        }
        $minutes = (int)floor(($now->getTimestamp() - $date->getTimestamp()) / 60);
        if ($minutes < 60) {
            return $minutes < 1 ? __('now') : __(':countm', ['count' => $minutes]);
        }
        if ($minutes < 1440) {
            return __(':counth', ['count' => intdiv($minutes, 60)]);
        }
        if (User::dateFormat($date, 'Y-m-d') === User::dateFormat($now->copy()->subDay(), 'Y-m-d')) {
            return __('Yesterday');
        }
        $year = User::dateFormat($date, 'Y') === User::dateFormat($now, 'Y');
        return User::dateFormat($date, $year ? 'M j' : 'M j, Y');
    }

    /** One state for one chip. A flagged ticket shows the flag there, and its status when the chip is pointed at. */
    public static function state($ticket)
    {
        $status = ucfirst($ticket->getStatusName());
        if (!empty($ticket->mi_needs_attention)) {
            return ['key' => 'attention', 'label' => __('Needs attention'), 'title' => __(':status, quiet for more than 5 days', ['status' => $status])];
        }
        return ['key' => Presenter::state($ticket), 'label' => $status, 'title' => __('Status: :status', ['status' => $status])];
    }

    /** Changes with every message, status or assignment, and never by time alone, so the reading pane knows when it is out of date. */
    public static function stamp($ticket)
    {
        return substr(sha1($ticket->updated_at.'|'.$ticket->threads_count.'|'.$ticket->status.'|'.$ticket->user_id.'|'.$ticket->mailbox_id), 0, 12);
    }

    /** Whether the customer wrote last on an open ticket: the list marks it the way a mail app marks unread mail. */
    public static function waiting($ticket)
    {
        return !empty($ticket->mi_waiting_on_team) && in_array(Presenter::state($ticket), ['active', 'pending'], true);
    }

    /** Whether we wrote last on an open ticket, so the next word is the customer's. */
    public static function responded($ticket)
    {
        return !empty($ticket->mi_last_replied_by_team) && in_array(Presenter::state($ticket), ['active', 'pending'], true);
    }

    /** What the columns of other modules hold for this ticket, sorted into chips and lines. Empty ones are left out. */
    public static function details(array $columns, $ticket, array $context)
    {
        $details = [];
        foreach ($columns as $key => $column) {
            $value = ColumnValue::normalize($column['value']($ticket, $context));
            if ($value === [] || $value === '') {
                continue;
            }
            $details[] = [
                'key' => $key, 'label' => $column['label'], 'badges' => is_array($value) ? $value : [],
                'text' => is_array($value) ? '' : $value, 'long' => !is_array($value) && mb_strlen($value) > self::CHIP_TEXT,
            ];
        }
        return $details;
    }
}
