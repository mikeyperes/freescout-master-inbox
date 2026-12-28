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
        DB::table('threads')->insert(['conversation_id' => $this->own->id, 'type' => Thread::TYPE_NOTE,
            'state' => Thread::STATE_DRAFT, 'body' => 'Private draft']);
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
        $base->check('preview targets designed slot', str_contains($base->visit('/master-inbox')->getContent(), 'id="mi-preview"'));
        $base->visit('/master-inbox?view_as='.$this->restricted->id);
        $base->check('read only preview', !str_contains($base->visit($path)->getContent(), '<form'));
        $base->denied('no writes', 403, fn() => $post(['operation' => 'note']));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($this->restricted);
        $base->denied('outside visibility', 404, fn() => $base->visit('/master-inbox/preview/'.$this->outside->id));
        $base->denied('bad cursor', 422, fn() => $base->visit($path.'?before=bad'));
        $html = $base->visit($path)->getContent();
        $base->check('bounded escaped history', substr_count($html, 'panel-heading') === 20 && !str_contains($html, '<img')
            && !str_contains($html, 'Private draft') && str_contains($html, 'data-mi-older'));
        preg_match('/before=(\d+)/', $html, $cursor);
        $base->check('messages name their writer and kind', substr_count($html, 'mi-message-customer') === 20 && !str_contains($html, 'mi-message-staff')
            && str_contains($html, 'class="mi-kind">Customer<'));
        $base->check('messages stand inside the one form', strpos($html, 'class="mi-peek-form"') < strpos($html, 'class="mi-messages"')
            && strpos($html, 'class="mi-messages"') < strpos($html, 'id="mi-message"') && substr_count($html, '<form') === 1);
        $base->check('no fixed color in the preview', !preg_match('/(?<!&)#(?!\d+ )[0-9a-f]{3,8}\b|rgba?\(|style\s*=/i', $html));
        $base->check('older messages', substr_count($base->visit($path.'?before='.$cursor[1])->getContent(), 'panel-heading') === 5);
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
        $post(['operation' => 'assign', 'assignee' => $this->admin->id]);
        $base->check('Core assignment', $this->own->fresh()->user_id == $this->admin->id);
        $base->denied('assignment revoked preview access', 404, fn() => $base->visit($path));
        $this->large();
        auth()->setUser($this->admin);
        $base->check('large list only offers current page previews', substr_count($base->visit('/master-inbox')->getContent(), 'data-mi-preview="') === 50);
    }
}
