<?php

namespace Modules\MasterInbox\Screen;

/** The named places of the screen where another module may add a control. This module leaves all of them empty. */
class Places
{
    /** Each place and where it stands. The README describes them for the author of another module. */
    const NAMES = ['page_command', 'page_notice', 'list_top', 'card_mark', 'card_actions', 'pane_actions', 'compose_actions'];

    /** What other modules put in one place, in its own box; nothing at all when the place is empty. */
    public static function show($name, array $context, $ticket = null)
    {
        ob_start();
        try {
            \Eventy::action('masterinbox.place', $name, $context, $ticket);
        } finally {
            $added = trim(ob_get_clean());
        }
        return $added === '' ? '' : '<div class="mi-place mi-place-'.$name.'">'.$added.'</div>';
    }
}
