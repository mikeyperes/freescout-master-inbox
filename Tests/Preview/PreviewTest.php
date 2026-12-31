<?php

namespace Modules\MasterInbox\Tests\Preview;

use App\Conversation;
use App\Thread;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Tests\ActionSchema;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Check what this module adds to Core's ticket page in the pane, who may open it, and that nothing here can send. */
class PreviewTest extends FeatureTest
{
    /** Core's columns that the page and the actions touch, and one ticket with a draft. */
    private function prepare()
    {
        ActionSchema::install();
        // Core's list of messages names these addresses. Nothing here opens one.
        foreach (['customers.update' => 'customers/{id}/edit', 'users.profile' => 'users/profile/{id}', 'conversations.create' => 'mailbox/{mailbox_id}/new-ticket',
            'conversations.clone_conversation' => 'mailbox/{mailbox_id}/clone-ticket/{from_thread_id}', 'conversations.ajax_html' => 'conversation/ajax-html/{action}'] as $name => $path) {
            \Route::get($path, function () { abort(404); })->name($name);
        }
        \Route::getRoutes()->refreshNameLookups();
        // Core cleans every message with this library, by Core's own rules. Only its cache on disk is left out.
        config(['purifier' => array_replace_recursive(require base_path('config/purifier.php'), ['cachePath' => null, 'settings' => ['default' => ['Cache.DefinitionImpl' => null]]])]);
        app()->register(\Mews\Purifier\PurifierServiceProvider::class);
        class_alias(\Mews\Purifier\Facades\Purifier::class, 'Purifier');
        class_alias(\Illuminate\Support\Facades\Request::class, 'Request');
        DB::table('conversations')->where('id', $this->own->id)->update(['type' => Conversation::TYPE_EMAIL]);
        DB::table('mailbox_user')->insert(['user_id' => $this->admin->id, 'mailbox_id' => $this->mailbox->id, 'after_send' => 1]);
        foreach ([Thread::STATE_PUBLISHED => '<b>Message</b><img src="x" onerror="bad()"><script>bad()</script>', Thread::STATE_DRAFT => 'Private draft'] as $state => $body) {
            DB::table('threads')->insert(['conversation_id' => $this->own->id, 'type' => Thread::TYPE_CUSTOMER, 'state' => $state, 'body' => $body,
                'customer_id' => $this->own->customer_id, 'created_at' => now()]);
        }
    }

    /** Core's page of the ticket, asked for as the list does it. */
    private function page($list = 'all')
    {
        $page = $this->base->visit('/conversation/'.$this->own->id.'?x_embed=1&x_inbox=1&x_list='.$list.'&folder_id='.$this->own->fresh()->folder_id);
        return $page;
    }

    /** What stands on Core's page in the pane, and that a ticket outside it stays Core's own. */
    private function additions()
    {
        $base = $this->base;
        $page = $this->page();
        $html = $page->getContent();
        $wrong = array_filter(['mi-inner', 'css/pane.css', 'js/ticket.js', 'data-mi-leave', 'mi-in-box', 'id="mi-ticket"', 'class="mi-answer-line"', 'class="mi-foot-bar"', 'data-mi-pick="snooze"', 'data-mi-do="spam"'],
            fn($part) => substr_count($html, $part) !== 1);
        $base->check('each part once, through Core\'s own hooks '.implode(', ', $wrong), !$wrong);
        $base->check('Forward and Move stand in the bar', (bool)preg_match('/\[reply\]\[note\].*\[delete\].*\[forward\]/', $html) && !str_contains($html, '[delete_mobile]'));
        $base->check('only this help desk may show it inside a page', $page->headers->get('Content-Security-Policy') === "frame-ancestors 'self'");
        $base->check('every icon of the pane is drawn in it', !array_diff($base->icons($html), array_keys(\Modules\MasterInbox\Screen\Icons::SHAPES)) && substr_count($html, 'class="mi-icons"') === 1);
        $base->unnamed(preg_replace('/<nav class="mi-foot-bar.*?<\/nav>/s', '', $html));
        $list = $base->visit('/master-inbox')->getContent();
        preg_match('/id="mi-ticket"[^>]*data-stamp="(\w+)"/', $html, $stamp);
        $base->check('card and pane carry the same stamp', str_contains($list, 'data-stamp="'.$stamp[1].'"'));
        $full = $base->visit('/conversation/'.$this->own->id.'?folder_id='.$this->own->fresh()->folder_id);
        $base->check('the full ticket page stays Core\'s own', !str_contains($full->getContent(), 'mi-') && !$full->headers->has('Content-Security-Policy'));
        $base->check('Core keeps the marks when it leads to another folder', str_contains($base->visit('/conversation/'.$this->own->id.'?x_embed=1&x_inbox=1&x_list=all')->getTargetUrl(), 'x_embed=1&x_inbox=1&x_list=all'));
    }

    /** What other modules say about and offer on a ticket stands in the pane too, by the folder the person came from. */
    private function others()
    {
        $base = $this->base;
        \Eventy::addFilter('masterinbox.columns', $column = function ($items) {
            return $items + ['label' => ['label' => 'Label', 'value' => fn() => [['label' => 'Tagged', 'tone' => 'mi-tone-3']]]];
        });
        \Eventy::addFilter('masterinbox.row_actions', $action = function ($items) {
            return request('status') === 'closed' ? $items + ['decide' => ['label' => 'Decide', 'url' => '/fixture']] : $items;
        });
        \Eventy::addAction('masterinbox.place', $place = function ($name, $context, $ticket) { echo '<i>'.$name.$ticket->id.'</i>'; }, 20, 3);
        $html = $this->page('closed')->getContent();
        $base->check('tags and offers of other modules in the pane', str_contains($html, 'mi-pill mi-tone-3" title="Tagged"') && str_contains($html, 'action="/fixture"'));
        $base->check('the folder is gone from the request afterwards', !request()->query->has('status'));
        $base->check('named places of the pane', str_contains($html, '<i>pane_actions'.$this->own->id.'</i>') && str_contains($html, '<i>compose_actions'.$this->own->id.'</i>'));
        $base->check('an offer made for one folder only stays there', !str_contains($this->page()->getContent(), 'Decide'));
        \Eventy::removeFilter('masterinbox.columns', $column);
        \Eventy::removeFilter('masterinbox.row_actions', $action);
        \Eventy::removeAction('masterinbox.place', $place, 20);
    }

    /** Check the switch, access and View As, then the two changes this route still makes. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $this->prepare();
        $path = '/master-inbox/preview/'.$this->own->id;
        $post = fn($data) => $base->visit($path, 'POST', $data);
        $base->denied('off read', 404, fn() => $base->visit($path));
        $base->denied('off write', 404, fn() => $post([]));
        $base->denied('off notices', 404, fn() => $base->visit('/master-inbox/notices'));
        $this->switches(['preview' => '1', 'refresh' => '1', 'snooze' => '1', 'shortcuts' => '1']);
        $html = $base->visit('/master-inbox?status=inbox')->getContent();
        $base->check('one reading pane, and on every card the address of Core\'s own page with the folder', substr_count($html, 'id="mi-preview"') === 1 && str_contains($html, 'mi-has-pane')
            && substr_count($html, 'data-mi-preview="') === substr_count($html, 'data-ticket=') && (bool)preg_match('/data-mi-preview="[^"]*\/conversation\/'.$this->own->id.'\?x_embed=1&amp;x_inbox=1&amp;x_list=inbox&amp;folder_id=/', $html));
        $base->check('no editor loads with the list', !str_contains($html, 'summernote') && !str_contains($html, 'js/ticket.js') && !str_contains($html, 'css/pane.css'));
        $base->check('an address for a ticket that is not on the list', str_contains($html, '/conversation/TICKET?x_embed=1'));
        $base->check('the older address leads to the same page', str_contains($base->visit($path)->getTargetUrl(), '/conversation/'.$this->own->id.'?x_embed=1&x_inbox=1'));
        $base->denied('an inbox from before the update gets no page into its pane', 409, fn() => $base->visit($path, 'GET', [], ['X-Requested-With' => 'XMLHttpRequest']));
        $this->additions();
        $this->others();
        $as = $base->visit('/master-inbox?view_as='.$this->restricted->id)->getContent();
        $base->check('in View As the cards lead to the page that only reads', str_contains($as, 'data-mi-preview="https://inbox.invalid/master-inbox/preview/'.$this->own->id.'?view_as='.$this->restricted->id) && !preg_match('/data-mi-preview="[^"]*\/conversation\//', $as));
        $read = $base->visit($path.'?x_embed=1&x_inbox=1&view_as='.$this->restricted->id)->getContent();
        $base->check('Core\'s own messages, cleaned by Core, and no draft', str_contains($read, 'id="thread-') && str_contains($read, '<b>Message</b>') && !str_contains($read, 'Private draft') && !str_contains($read, 'bad()'));
        $base->check('nothing to write with in View As', !preg_match('/<form|<textarea|data-mi-(do|pick|write|step)|conv-reply/', $read) && str_contains($read, 'data-mi-leave'));
        $base->denied('no writes', 403, fn() => $post(['operation' => 'status']));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($this->restricted);
        $base->denied('outside visibility', 404, fn() => $base->visit('/master-inbox/preview/'.$this->outside->id));
        auth()->setUser($this->admin);
        foreach (['reply', 'note', 'forward', ''] as $operation) {
            $base->denied('no "'.$operation.'" here, answers are Core\'s work', 422, fn() => $post(['operation' => $operation, 'body' => 'x', 'send' => 'yes']));
        }
        $base->check('nothing was written', Thread::where('type', Thread::TYPE_MESSAGE)->count() === 0 && Thread::where('type', Thread::TYPE_NOTE)->count() === 0);
        $post(['operation' => 'status', 'status' => Conversation::STATUS_CLOSED]);
        $base->check('Core status', $this->own->fresh()->status == Conversation::STATUS_CLOSED);
        $post(['operation' => 'assign', 'assignee' => $this->admin->id]);
        $base->check('Core assignment', $this->own->fresh()->user_id == $this->admin->id);
        session()->flash('flash_success_floating', 'Email Sent');
        $base->check('Core\'s own message for the inbox', str_contains($base->visit('/master-inbox/notices')->getContent(), 'alert-floating') && str_contains($base->visit('/master-inbox/notices')->getContent(), 'Email Sent'));
        auth()->setUser($this->restricted);
        $base->denied('assignment revoked preview access', 404, fn() => $base->visit($path));
        $this->large();
        auth()->setUser($this->admin);
        $base->check('large list only offers current page previews', substr_count($base->visit('/master-inbox')->getContent(), 'data-mi-preview="') === 50);
    }
}
