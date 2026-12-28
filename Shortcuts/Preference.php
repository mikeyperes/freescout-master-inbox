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

    /** Use the ticket's own Reply button if the preview feature is disabled. */
    public function compose()
    {
        if (request()->input('mi_compose') === '1' && \Route::currentRouteName() === 'conversations.view'
            && auth()->check() && !session('masterinbox_view_as') && $this->enabled()) {
            echo view('masterinbox::shortcuts.compose')->render();
        }
    }
}
