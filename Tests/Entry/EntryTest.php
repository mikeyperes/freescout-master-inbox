<?php

namespace Modules\MasterInbox\Tests\Entry;

use App\Folder;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Entry\Inbox;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Exercise both native FreeScout folder collections and their target list. */
class EntryTest extends FeatureTest
{
    /** Verify scope, compatibility, duplication, count parity and request-local caching. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $mailbox = $this->mailbox;
        $base->check('off leaves sidebar alone', !($mailbox->getAssesibleFolders()->first() instanceof Inbox));
        $base->check('off leaves dashboard alone', !($mailbox->getMainFolders()->first() instanceof Inbox));
        $this->switches(['entry' => '1', 'snooze' => '1']);
        $sidebar = $mailbox->getAssesibleFolders();
        $dashboard = $mailbox->getMainFolders();
        $expected = route('master_inbox.index', ['status' => 'inbox', 'mailbox' => $mailbox->id]);
        foreach ([$sidebar, $dashboard] as $items) {
            $first = $items->first();
            $base->check('native Inbox entry first', $first instanceof Inbox && $first->getTypeName() === 'Inbox'
                && $first->getTypeIcon() === 'inbox' && $first->url($mailbox->id) === $expected);
            $base->check('other folders preserved', $items->contains('type', Folder::TYPE_ASSIGNED));
            $base->check('count and destination agree', $first->getCount() === $base->listing(['status' => 'inbox', 'mailbox' => $mailbox->id])['conversations']->total());
        }
        $base->denied('malformed target rejected', 422, fn() => $base->listing(['status' => 'inbox', 'mailbox' => ['bad']]));
        auth()->setUser($this->restricted);
        $base->check('hidden mailbox not linked', !($this->other->getAssesibleFolders()->first() instanceof Inbox));
        $base->denied('inaccessible target rejected', 404, fn() => $base->listing(['status' => 'inbox', 'mailbox' => $this->other->id]));
        $base->visit('/master-inbox/snooze/'.$this->own->id, 'POST', ['until' => now()->addDay()->format('Y-m-d\TH:i')]);
        $data = $base->listing(['status' => 'inbox', 'mailbox' => $mailbox->id]);
        $base->check('snoozed and restricted count', $mailbox->getMainFolders()->first()->getCount() === $data['counts']['inbox']);
        auth()->setUser($this->admin);
        $this->large();
        $data = $base->listing(['status' => 'inbox', 'mailbox' => $mailbox->id]);
        // A new request, so nothing is counted already.
        $base->visit('/master-inbox/settings');
        DB::flushQueryLog();
        DB::enableQueryLog();
        $entry = $mailbox->getMainFolders()->first();
        $mailbox->getAssesibleFolders();
        $this->other->getMainFolders();
        $queries = array_filter(DB::getQueryLog(), fn($query) => str_contains($query['query'], 'inbox_count'));
        $base->check('one aggregate across both surfaces and mailboxes', count($queries) === 1 && $entry->getCount() === $data['counts']['inbox']);
        $legacy = new Folder();
        $type = 'Modules\InboxFolder\Providers\InboxFolderServiceProvider::TYPE_INBOX';
        if (defined($type)) {
            $legacy->type = constant($type);
        } else {
            $legacy = clone $entry;
        }
        $items = \Eventy::filter('mailbox.folders', collect([$legacy, $entry]), $mailbox);
        $base->check('one Inbox during transition', $items->filter(fn($item) => $item instanceof Inbox || $item->type == $legacy->type)->count() === 1);
    }
}
