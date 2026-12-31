<?php

namespace Modules\MasterInbox\Preview;

use App\Conversation;

/** The address under which the reading pane shows FreeScout's own ticket page, and how that page knows it stands in the pane. */
class Address
{
    /**
     * FreeScout leaves its menu and footer out of a page asked for with x_embed, and repeats every parameter that begins with x_ in its
     * own links and redirects. So x_inbox, which is ours, stays with the page in the same way and no redirect loses it.
     */
    const MARKS = ['x_embed' => 1, 'x_inbox' => 1];

    /** The page of one ticket for the pane. The folder shown in the list goes with it, because another module may offer an action in one folder only. */
    public static function of($id, $folder, $list, array $context)
    {
        $marks = self::MARKS + ['x_list' => $list];
        if ($context['view_as_id']) {
            // An administrator who looks as someone else gets this module's own page, which has nothing to write with.
            return route('master_inbox.preview', ['id' => $id, 'view_as' => $context['view_as_id']] + $marks);
        }
        return Conversation::conversationUrl($id, $folder, null, $marks);
    }

    /** Whether this request asks for a page inside the pane. */
    public static function here()
    {
        $request = request();
        return $request->query('x_embed') == 1 && $request->query('x_inbox') == 1;
    }

    /** Whether the page being made is a ticket inside the pane, FreeScout's own or the read-only one. */
    public static function ticket()
    {
        return self::here() && in_array(\Route::currentRouteName(), ['conversations.view', 'master_inbox.preview'], true);
    }

    /** The folder the list showed when the ticket was opened. */
    public static function folder()
    {
        $folder = request()->query('x_list');
        return is_string($folder) && preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $folder) ? $folder : 'all';
    }
}
