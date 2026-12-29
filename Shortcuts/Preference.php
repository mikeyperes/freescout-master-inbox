<?php

namespace Modules\MasterInbox\Shortcuts;

use App\Option;
use Modules\MasterInbox\Services\Features;

/** Store a personal shortcut preference in FreeScout's option store. */
class Preference
{
    /** Keep each person's opt-out independent of the shared switch. */
    private function key()
    {
        return 'masterinbox_keys_'.auth()->id();
    }

    /** An administrator may disable shortcuts for everyone. */
    public function enabled()
    {
        return Features::enabled('shortcuts') && (string)Option::get($this->key(), '1') === '1';
    }

    /** Save only an explicit binary value for the current actor. */
    public function save($value)
    {
        abort_unless(Features::enabled('shortcuts'), 404);
        abort_unless(in_array($value, ['0', '1'], true), 422);
        $key = $this->key();
        Option::set($key, $value);
        unset(Option::$cache[$key]);
    }

    /** Let the ticket's own page press its Reply or Forward button when the inbox asked for it in the address. Nothing is sent. */
    public function compose()
    {
        // Summary: opens the ticket's own reply or forward box for a person who comes from the inbox.
        // Issue: asked for in the query, it was lost whenever Core sent the person on to another folder of the ticket, as it does for one's own tickets.
        // Solution: the wish stands after the #, which a browser keeps across that step, and the page's own script reads it.
        // Test: Preview/PreviewTest, "forward leads to the ticket's own box", and Tests/browser.mjs.
        if (\Route::currentRouteName() === 'conversations.view' && auth()->check() && !session('masterinbox_view_as')
            && ($this->enabled() || Features::enabled('preview'))) {
            echo view('masterinbox::shortcuts.compose')->render();
        }
    }
}
