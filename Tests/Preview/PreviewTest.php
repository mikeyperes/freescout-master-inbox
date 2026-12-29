<?php

namespace Modules\MasterInbox\Tests\Preview;

use App\Conversation;
use App\Thread;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Preview\Message;
use Modules\MasterInbox\Tests\ActionSchema;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Run a real private note, assignment and status change, never submit an outbound reply. */
class PreviewTest extends FeatureTest
{
    /** Prepare the isolated Core note action and a long mixed history. */
    private function prepare()
    {
        ActionSchema::install();
        class_alias(\Illuminate\Support\Facades\Validator::class, 'Validator');
        class_alias(\Illuminate\Support\Facades\Response::class, 'Response');
        \Route::get('/fixture-undo/{thread_id}/{token}', function () { abort(404); })->name('conversations.undo');
        \Route::getRoutes()->refreshNameLookups();
        DB::table('conversations')->where('id', $this->own->id)->update(['type' => Conversation::TYPE_EMAIL]);
        for ($i = 0; $i < 25; $i++) {
            DB::table('threads')->insert(['conversation_id' => $this->own->id, 'type' => Thread::TYPE_CUSTOMER,
                'state' => Thread::STATE_PUBLISHED, 'body' => '<b>Message</b><img src="x" onerror="bad()">', 'customer_id' => $this->own->customer_id,
                'created_at' => now()]);
        }
        $last = DB::table('threads')->max('id');
        DB::table('threads')->where('id', $last)->update(['has_attachments' => 1, 'from' => 'writer@example.invalid']);
        DB::table('attachments')->insert([['thread_id' => $last, 'file_name' => '<b>plan</b>.pdf', 'file_dir' => '1/2/3/', 'size' => 2048, 'embedded' => 0, 'public' => 0],
            ['thread_id' => $last, 'file_name' => 'logo.png', 'file_dir' => '1/2/4/', 'size' => 10, 'embedded' => 1, 'public' => 0]]);
        DB::table('threads')->insert(['conversation_id' => $this->own->id, 'type' => Thread::TYPE_NOTE,
            'state' => Thread::STATE_DRAFT, 'body' => 'Private draft']);
    }

    /** What other modules say about and offer on a ticket stands in the pane too, by the folder the person came from. */
    private function others($path)
    {
        \Eventy::addFilter('masterinbox.columns', $column = function ($items) {
            return $items + ['label' => ['label' => 'Label', 'value' => fn() => [['label' => 'Tagged', 'tone' => 'mi-tone-3']]]];
        });
        \Eventy::addFilter('masterinbox.row_actions', $action = function ($items) {
            return request('status') === 'closed' ? $items + ['decide' => ['label' => 'Decide', 'url' => '/fixture']] : $items;
        });
        $here = $this->base->visit($path.'?status=closed')->getContent();
        $this->base->check('tags and offers of other modules in the pane', str_contains($here, 'mi-pill mi-tone-3" title="Tagged"') && str_contains($here, 'action="/fixture"'));
        $this->base->check('an offer made for one folder only stays there', !str_contains($this->base->visit($path)->getContent(), 'Decide'));
        \Eventy::addAction('masterinbox.place', $place = function ($name, $context, $ticket) { echo '<i>'.$name.$ticket->id.'</i>'; }, 20, 3);
        $here = $this->base->visit($path)->getContent();
        $this->base->check('named places of the pane', str_contains($here, '<i>pane_actions'.$this->own->id.'</i>') && str_contains($here, '<i>compose_actions'.$this->own->id.'</i>'));
        \Eventy::removeFilter('masterinbox.columns', $column);
        \Eventy::removeFilter('masterinbox.row_actions', $action);
        \Eventy::removeAction('masterinbox.place', $place, 20);
    }

    /** Validate the guarded page and read limits before exercising actions. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $this->prepare();
        $path = '/master-inbox/preview/'.$this->own->id;
        $post = fn($data) => $base->visit($path, 'POST', $data);
        $base->denied('off read', 404, fn() => $base->visit($path));
        $base->denied('off write', 404, fn() => $post([]));
        $this->switches(['preview' => '1', 'refresh' => '1']);
        $html = $base->visit('/master-inbox?status=inbox')->getContent();
        $base->check('one reading pane, always there, and an address on every card that keeps the folder', substr_count($html, 'id="mi-preview"') === 1 && str_contains($html, 'mi-has-pane')
            && substr_count($html, 'data-mi-preview="') === substr_count($html, 'data-ticket=') && str_contains($html, '/preview/'.$this->own->id.'?status=inbox&amp;view_as=0"'));
        $base->visit('/master-inbox?view_as='.$this->restricted->id);
        $base->check('read only preview', !str_contains($base->visit($path)->getContent(), '<form'));
        $base->denied('no writes', 403, fn() => $post(['operation' => 'note']));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($this->restricted);
        $base->denied('outside visibility', 404, fn() => $base->visit('/master-inbox/preview/'.$this->outside->id));
        $base->denied('bad cursor', 422, fn() => $base->visit($path.'?before=bad'));
        $html = $base->visit($path)->getContent();
        $base->check('bounded escaped history', substr_count($html, '<details class="mi-message ') === 20 && substr_count($html, '" open>') === 1 && !str_contains($html, '<img')
            && !str_contains($html, 'Private draft') && str_contains($html, 'data-mi-older'));
        preg_match('/before=(\d+)/', $html, $cursor);
        $base->check('messages name their writer and kind', substr_count($html, 'mi-message-customer') === 20 && !str_contains($html, 'mi-message-staff')
            && str_contains($html, 'class="mi-kind">Customer<'));
        $base->check('the answer box stands under the messages, in the one form', strpos($html, 'class="mi-messages"') < strpos($html, 'class="mi-write"')
            && strpos($html, 'class="mi-write"') < strpos($html, 'id="mi-message"') && substr_count($html, '<form') === 1);
        $base->check('attachments by name and size, not the pictures inside a message', substr_count($html, 'title="&lt;b&gt;plan&lt;/b&gt;.pdf"') === 1 && str_contains($html, '1 attachment <small>2 KB') && !str_contains($html, 'logo.png'));
        $base->check('forward leads to the ticket\'s own box, never to a sender here', str_contains($html, '/conversation/'.$this->own->id.'?folder_id='.$this->own->folder_id.'#mi-forward"'));
        $base->check('says who wrote to whom', str_contains($html, 'writer@example.invalid to '.$this->mailbox->name));
        // The bar at the foot of a phone always shows its words.
        $base->unnamed(preg_replace('/<nav class="mi-pane-foot.*?<\/nav>/s', '', $html));
        $page = $base->visit('/master-inbox')->getContent();
        $base->check('every icon of the pane is drawn on the page', !array_diff($base->icons($html.$page), array_keys(\Modules\MasterInbox\Screen\Icons::SHAPES)));
        preg_match('/data-mi-open="'.$this->own->id.'" data-stamp="(\w+)"/', $html, $stamp);
        $base->check('card and pane carry the same stamp', str_contains($page, 'data-ticket="'.$this->own->id.'"') && str_contains($page, 'data-stamp="'.$stamp[1].'"'));
        $this->others($path);
        $base->check('no fixed color in the preview', !preg_match('/(?<!&)#(?!\d+ )[0-9a-f]{3,8}\b|rgba?\(|style\s*=/i', $html));
        $base->check('older messages', substr_count($older = $base->visit($path.'?before='.$cursor[1])->getContent(), '<details class="mi-message ') === 5 && !str_contains($older, '" open>'));
        preg_match('/name="revision" value="([^"]+)"/', $html, $revision);
        $data = ['revision' => $revision[1], 'body' => '<b>Internal text</b>', 'to' => 'ignored', 'subtype' => Thread::SUBTYPE_FORWARD];
        $base->denied('explicit send required', 422, fn() => $post(['operation' => 'reply'] + $data));
        $base->denied('unknown action', 422, fn() => $post(['operation' => 'forward'] + $data));
        $base->denied('stale composer', 409, fn() => $post(['operation' => 'note', 'revision' => 'stale'] + $data));
        $base->denied('blank note', 422, fn() => $post(['operation' => 'note', 'body' => ''] + $data));
        // Only construct the sanitized payload. Do not call the sender.
        $payload = (new Message())->payload(Request::create('/', 'POST', ['send' => 'yes'] + $data), $this->own->fresh(), false);
        $base->check('reply payload only, no delivery', $payload['action'] === 'send_reply' && !$payload['is_note']
            && $payload['to'] === $this->own->customer_email && !isset($payload['subtype']) && !str_contains($payload['body'], '<b>'));
        $post(['operation' => 'note'] + $data);
        $base->check('a note is marked as one', substr_count($base->visit($path)->getContent(), 'mi-message mi-message-note') === 1);
        $base->check('Core note only', Thread::orderBy('id', 'desc')->first()->type == Thread::TYPE_NOTE
            && Thread::where('type', Thread::TYPE_MESSAGE)->count() === 0);
        $post(['operation' => 'status', 'status' => Conversation::STATUS_CLOSED]);
        $base->check('Core status', $this->own->fresh()->status == Conversation::STATUS_CLOSED);
        $base->check('a changed ticket carries another stamp', !str_contains($base->visit($path)->getContent(), 'data-stamp="'.$stamp[1].'"'));
        $post(['operation' => 'assign', 'assignee' => $this->admin->id]);
        $base->check('Core assignment', $this->own->fresh()->user_id == $this->admin->id);
        $base->denied('assignment revoked preview access', 404, fn() => $base->visit($path));
        $this->large();
        auth()->setUser($this->admin);
        $base->check('large list only offers current page previews', substr_count($base->visit('/master-inbox')->getContent(), 'data-mi-preview="') === 50);
    }
}
