<?php

namespace Modules\MasterInbox\Entry;

use Modules\MasterInbox\Services\Features;

/** Supply a single native Inbox entry on both Core mailbox surfaces. */
class Controller
{
    private $collecting = false;

    /** Respect an earlier dashboard provider, otherwise let Core construct its own defaults. */
    public function dashboard($items, $mailbox)
    {
        if ($this->collecting || !$this->enabled()) {
            return $items;
        }
        if (!$items) {
            $this->collecting = true;
            try {
                $items = $mailbox->getMainFolders();
            } finally {
                $this->collecting = false;
            }
        }
        return $this->prepend($items, $mailbox);
    }

    /** Use the existing sidebar collection without changing its other entries. */
    public function sidebar($items, $mailbox)
    {
        return $this->enabled() ? $this->prepend($items, $mailbox) : $items;
    }

    /** Skip unrelated console work and unauthenticated requests. */
    private function enabled()
    {
        return auth()->check() && request()->hasSession() && auth()->user()->isActive() && Features::enabled('entry');
    }

    /** Suppress only the legacy virtual Inbox during the reversible overlap. */
    private function prepend($items, $mailbox)
    {
        $counts = app(Counts::class)->visible();
        $legacy = 'Modules\InboxFolder\Providers\InboxFolderServiceProvider::TYPE_INBOX';
        $result = collect();
        if (isset($counts[$mailbox->id])) {
            $result->push(Inbox::link($mailbox, (int)$counts[$mailbox->id]));
        }
        foreach ($items as $item) {
            if ($item instanceof Inbox || (!$item->exists && defined($legacy) && $item->type == constant($legacy))) {
                continue;
            }
            $result->push($item);
        }
        return $result;
    }
}
