<?php

namespace Modules\MasterInbox\Screen;

use Modules\MasterInbox\Entry\Counts;
use Modules\MasterInbox\Refresh\Presenter;
use Modules\MasterInbox\Services\Listing;

/** Sort the folders of the list into the groups of the folder column. */
class Folders
{
    /** Each known folder's icon. Any other folder gets a plain one. */
    const ICONS = [
        'inbox' => 'inbox', 'responded' => 'send', 'closed' => 'circle-check', 'drafts' => 'file-pen', 'spam' => 'shield-alert',
        'all' => 'mails', 'waiting_us' => 'hourglass', 'waiting_customer' => 'message-circle', 'snoozed' => 'clock',
    ];
    /** This module's own added folders. Those of other modules follow in their own group. */
    const WAITING = ['waiting_us', 'waiting_customer', 'snoozed'];

    private $mailboxes;

    /** The mailbox counts are the ones of the mailbox entry links, read once per request. */
    public function __construct(Counts $mailboxes)
    {
        $this->mailboxes = $mailboxes;
    }

    /** The groups in reading order, each with its entries. A group without entries is left out, but "Your views" stays while one can be saved. */
    public function groups(array $folders, array $counts, array $extensions, array $params, callable $link, $manageViews)
    {
        $groups = ['folders' => [], 'waiting' => [], 'more' => [], 'views' => []];
        foreach ($folders as $key => $label) {
            $added = $extensions['folders'][$key] ?? null;
            $group = isset(Listing::FOLDERS[$key]) ? 'folders'
                : (isset($added['personal_id']) ? 'views' : (in_array($key, self::WAITING, true) ? 'waiting' : 'more'));
            $groups[$group][] = [
                'key' => $key, 'label' => $label, 'count' => $counts[$key], 'url' => $link(['status' => $key]),
                'icon' => $group === 'views' ? 'bookmark' : (self::ICONS[$key] ?? 'folder'), 'open' => $params['status'] === $key,
            ];
        }
        $titles = ['folders' => __('Folders'), 'waiting' => __('Waiting'), 'more' => __('More folders'), 'views' => __('Your views')];
        $result = [];
        foreach ($groups as $key => $entries) {
            if ($entries || ($key === 'views' && $manageViews)) {
                $result[$key] = ['title' => $titles[$key], 'entries' => $entries];
            }
        }
        return $result;
    }

    /** Every visible mailbox with its open tickets. Choosing the one in use shows all of them again. */
    public function mailboxes(array $context, array $params, callable $link)
    {
        $counts = $this->mailboxes->visible();
        return $context['mailboxes']->map(function ($mailbox) use ($counts, $params, $link) {
            $open = (int)($params['mailbox'] ?? 0) === (int)$mailbox->id;
            return ['label' => $mailbox->name, 'count' => $counts[$mailbox->id] ?? 0, 'tone' => Presenter::tone($mailbox->id),
                'open' => $open, 'url' => $link(['mailbox' => $open ? null : $mailbox->id])];
        })->all();
    }
}
