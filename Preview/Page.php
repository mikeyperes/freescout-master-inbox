<?php

namespace Modules\MasterInbox\Preview;

use App\Misc\ConversationActionButtons;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Screen\Card;
use Modules\MasterInbox\Screen\Places;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\Listing;

/**
 * Dresses FreeScout's own ticket page for the reading pane, through FreeScout's hooks alone.
 *
 * The page, its editor, sending, drafts and files stay FreeScout's, with everything other modules add to them. This adds the look, the
 * inbox's own actions and what the inbox around it has to know. On every page outside the pane each of these does nothing.
 */
class Page
{
    /** After what other modules print in the same place. */
    const LATE = 90;


    /** Attach everything. Tests/freescout.php names each place that an update of FreeScout has taken away. */
    public function register()
    {
        \Eventy::addAction('layout.head', [$this, 'head'], self::LATE);
        \Eventy::addAction('body.class', [$this, 'mark']);
        \Eventy::addFilter('conversation.get_action_buttons', [$this, 'buttons'], self::LATE, 2);
        \Eventy::addAction('conversation.action_buttons', [$this, 'bar'], self::LATE, 1);
        \Eventy::addAction('conversation.append_action_buttons', [$this, 'menu'], self::LATE, 1);
        \Eventy::addAction('conversation.convinfo.prepend', [$this, 'chips'], 10, 1);
        \Eventy::addAction('conversation.after_subject_block', [$this, 'foot'], self::LATE, 1);
        \Eventy::addAction('conv_editor.editor_toolbar_prepend', [$this, 'compose'], self::LATE, 2);
        \Eventy::addAction('layout.body_bottom', [$this, 'script'], self::LATE);
        \Eventy::addFilter('middleware.web.custom_handle.response', [$this, 'guard'], 30, 2);
    }

    /** The two style sheets of the pane. */
    public function head()
    {
        $this->show('head');
    }

    /** The name the style sheet looks for on the page's body. */
    public function mark()
    {
        if (Address::ticket()) {
            echo ' mi-inner ';
        }
    }

    /** Forward and Move stand in the bar, not in the menu, and Delete is not repeated for a phone. */
    public function buttons($actions, $conversation)
    {
        if (!Address::ticket()) {
            return $actions;
        }
        unset($actions['delete_mobile']);
        foreach (['forward', 'move'] as $key) {
            if (isset($actions[$key])) {
                $actions[$key]['location'] = ConversationActionButtons::LOCATION_TOOLBAR;
            }
        }
        return $actions;
    }

    /** The inbox's own actions beside FreeScout's. The style sheet sets the order of all of them. */
    public function bar($conversation)
    {
        $this->show('bar', $conversation);
    }

    /** The attention flag and what other modules offer on a ticket of the list, in FreeScout's menu. */
    public function menu($conversation)
    {
        $this->show('menu', $conversation);
    }

    /** The mailbox, a snooze and what other modules say about the ticket, before FreeScout's own status and assignee. */
    public function chips($conversation)
    {
        $this->show('chips', $conversation);
    }

    /** The line that opens an answer, the bar at the foot of a phone, and what the inbox's script reads. */
    public function foot($conversation)
    {
        $this->show('foot', $conversation);
    }

    /** The place other modules may use beside the send button. */
    public function compose($mailbox, $conversation)
    {
        if (Address::ticket() && $conversation && ($known = $this->about($conversation))['ticket']) {
            echo Places::show('compose_actions', $known['context'], $known['ticket']);
        }
    }

    /** The script that connects the page with the inbox around it. */
    public function script()
    {
        $this->show('script');
    }

    /** Only this help desk's own pages may show a page of the pane inside themselves, also where FreeScout's own setting allows every site. */
    public function guard($response, $request)
    {
        if (Address::here()) {
            $response->headers->set('Content-Security-Policy', "frame-ancestors 'self'", false);
        }
        return $response;
    }

    /** Print one part, with what is known about the ticket when it needs that. */
    private function show($part, $conversation = null)
    {
        if (Address::ticket()) {
            echo view('masterinbox::pane.'.$part, $conversation ? $this->about($conversation) : [])->render();
        }
    }

    /**
     * What the inbox knows about a ticket. "ticket" is null for one the inbox would not list, such as in an archived mailbox:
     * FreeScout decides whether it may be read, and the inbox then offers no action of its own on it.
     */
    private function about($conversation)
    {
        // Read once for a page: it stays with the request, so the next one starts fresh.
        $page = request()->attributes;
        $key = 'masterinbox_ticket_'.$conversation->id;
        if (!$page->has($key)) {
            $access = app(Access::class);
            $context = $access->resolveViewContext(request());
            $ticket = $access->newScopedConversationQuery($context)->where('conversations.id', $conversation->id)->first();
            $readonly = $context['view_as_id'] || !auth()->user()->can('update', $conversation);
            $known = compact('context', 'ticket', 'conversation', 'readonly') + ['details' => [], 'added' => [], 'asleep' => null, 'customer' => Card::customer($conversation)];
            if ($ticket) {
                app(InboxController::class)->decorateConversation($ticket);
                $known['details'] = Card::details(app(Listing::class)->extensions($context, false)['columns'], $ticket, $context);
                $known['asleep'] = app(\Modules\MasterInbox\Snooze\Service::class)->until($context, $ticket);
                $known['added'] = $readonly ? [] : $this->offers($ticket, $context);
            }
            $page->set($key, $known);
        }
        return $page->get($key);
    }

    /** What other modules offer on the ticket in the folder it was opened from. They read that folder as the list's "status". */
    private function offers($ticket, array $context)
    {
        $query = request()->query;
        $query->set('status', Address::folder());
        try {
            return \Eventy::filter('masterinbox.row_actions', [], $ticket, $context);
        } finally {
            // Left in place it would go into every address FreeScout makes for this page.
            $query->remove('status');
        }
    }
}
