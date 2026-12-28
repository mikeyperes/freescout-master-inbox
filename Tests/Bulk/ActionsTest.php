<?php

namespace Modules\MasterInbox\Tests\Bulk;

use App\Conversation;
use App\Folder;
use App\Mailbox;
use App\Thread;
use App\User;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Tests\BaseTest;

/** Exercise native actions on synthetic tickets with no delivery listeners. */
class ActionsTest
{
    private $base;
    private $source;

    /** Supply the history and folder columns used by Core. */
    private function prepare()
    {
        DB::statement('CREATE TABLE conversation_folder (conversation_id INTEGER, folder_id INTEGER)');
        foreach (['conversations' => 'updated_at user_updated_at closed_at closed_by_user_id meta',
            'threads' => 'user_id status action_type action_data source_via source_type created_by_user_id updated_at body'] as $table => $fields) {
            foreach (explode(' ', $fields) as $column) {
                DB::statement("ALTER TABLE $table ADD $column");
            }
        }
        foreach ([\App\Events\ConversationStatusChanged::class, \App\Events\ConversationUserChanged::class] as $event) {
            app('events')->listen($event, \App\Listeners\UpdateMailboxCounters::class);
        }
        $this->source = Mailbox::findOrFail(Folder::first()->mailbox_id);
        foreach ([Folder::TYPE_CLOSED, Folder::TYPE_SPAM] as $type) {
            DB::table('folders')->insert(['mailbox_id' => $this->source->id, 'type' => $type]);
        }
    }

    /** Allocate synthetic ticket IDs in SQLite. */
    private function ticket($user)
    {
        return DB::table('conversations')->insertGetId([
            'user_id' => $user->id, 'mailbox_id' => $this->source->id,
            'folder_id' => $this->source->folders()->where('type', Folder::TYPE_ASSIGNED)->first()->id,
            'state' => Conversation::STATE_PUBLISHED, 'status' => Conversation::STATUS_ACTIVE,
            'created_at' => date('Y-m-d H:i:s'), 'customer_id' => DB::table('customers')->value('id'),
        ]);
    }

    /** Dispatch through authentication and View As protection. */
    private function post($ids, $operation, $extra = [])
    {
        return $this->base->visit('/master-inbox/bulk', 'POST', compact('ids', 'operation') + $extra)->getData(true);
    }

    /** Verify switches, visibility and validation before the first successful change. */
    private function boundaries($actor, $own)
    {
        $base = $this->base;
        $settings = '/master-inbox/settings';
        $base->check('off hides picker', !str_contains($base->visit('/master-inbox')->getContent(), 'data-mi-operation'));
        $base->denied('off blocks direct posts', 404, fn() => $this->post([$own], 'close'));
        $base->denied('reject invalid switch', 422, fn() => $base->visit($settings, 'POST', ['landing' => '0', 'bulk' => 'yes']));
        $base->visit($settings, 'POST', ['landing' => '0', 'bulk' => '1']);
        $base->check('picker on in inbox', str_contains($base->visit('/master-inbox')->getContent(), 'data-mi-operation'));
        $base->check('View As hides picker', !str_contains($base->visit('/master-inbox?view_as='.$actor->id)->getContent(), 'data-mi-operation'));
        $base->denied('session View As blocks direct post', 403, fn() => $this->post([$own], 'close', ['view_as' => '0']));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($actor);
        $base->denied('staff cannot change switch', 403, fn() => $base->visit($settings, 'POST', ['landing' => '0', 'bulk' => '0']));
        foreach ([[], [$own, $own], [$own, 'bad'], [[$own]], range(1, InboxController::PAGE_SIZE + 1)] as $ids) {
            $base->denied('malformed, duplicate or oversized selection', 422, fn() => $this->post($ids, 'close'));
        }
        $base->denied('unsupported action', 422, fn() => $this->post([$own], 'send_reply'));
        $base->denied('missing target', 422, fn() => $this->post([$own], 'move'));
        $base->check('bad batch made no changes', !Thread::where('conversation_id', $own)->exists());
    }

    /** Execute each native action and check persisted history and counts. */
    public function run(BaseTest $base)
    {
        $this->base = $base;
        $this->prepare();
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $actor = $this->source->users()->get()->first(fn($user) => $user->canSeeOnlyAssignedConversations());
        auth()->setUser($admin);
        $own = $this->ticket($actor);
        $other = $this->ticket($admin);
        $next = $this->ticket($actor);
        $this->boundaries($actor, $own);
        $result = $this->post([$own, $other, $next], 'close');
        $base->check('Core close continues after refusal', $result['done'] === [$own, $next] && $result['refused'] === [$other]
            && Conversation::find($other)->status == Conversation::STATUS_ACTIVE && Conversation::find($next)->closed_by_user_id == $actor->id);
        $base->check('Core reopen restores active', $this->post([$own], 'reopen')['done'] === [$own]
            && Conversation::find($own)->status == Conversation::STATUS_ACTIVE);
        $base->check('Core spam updates folder and counter', $this->post([$own], 'spam')['done'] === [$own]
            && Conversation::find($own)->status == Conversation::STATUS_SPAM
            && Folder::find(Conversation::find($own)->folder_id)->total_count > 0);
        $disabled = User::where('status', User::STATUS_DISABLED)->first();
        $base->check('invalid assignee refused', $this->post([$own], 'assign', ['assignee' => $disabled->id])['refused'] === [$own]);
        $target = Mailbox::where('id', '!=', $this->source->id)->get()->first(fn($mailbox) => $mailbox->isActive() && !$mailbox->userHasAccess($actor->id));
        $base->check('forbidden move refused', $this->post([$own], 'move', ['destination' => $target->id])['refused'] === [$own]);
        $base->check('Core assignment transfers ticket', $this->post([$own], 'assign', ['assignee' => $admin->id])['done'] === [$own]
            && Conversation::find($own)->user_id == $admin->id);
        $base->check('assignment removes previous access', $this->post([$own], 'close')['refused'] === [$own]);
        auth()->setUser($admin);
        DB::table('folders')->insert(['mailbox_id' => $target->id, 'type' => Folder::TYPE_SPAM]);
        $base->check('Core move updates both counters', $this->post([$own], 'move', ['destination' => $target->id])['done'] === [$own]
            && Conversation::find($own)->mailbox_id == $target->id
            && $target->folders()->where('type', Folder::TYPE_SPAM)->value('total_count') == 1
            && $this->source->folders()->where('type', Folder::TYPE_SPAM)->value('total_count') == 0);
        $history = Thread::where('conversation_id', $own)->orderBy('id')->get();
        $base->check('only activity lines, including move', $history->count() === 5
            && $history->every(fn($line) => $line->type == Thread::TYPE_LINEITEM)
            && $history->last()->action_type == Thread::ACTION_TYPE_MOVED_FROM_MAILBOX);
        DB::statement("WITH RECURSIVE series(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM series WHERE n<10000)
            INSERT INTO conversations (user_id, mailbox_id, state, status, created_at)
            SELECT ?, ?, ?, ?, CURRENT_TIMESTAMP FROM series",
            [$admin->id, $this->source->id, Conversation::STATE_PUBLISHED, Conversation::STATUS_ACTIVE]);
        $page = array_map(fn() => $this->ticket($admin), range(1, InboxController::PAGE_SIZE));
        $base->check('full page through Core', $this->post($page, 'close')['done'] === $page
            && Conversation::whereIn('id', $page)->where('status', Conversation::STATUS_CLOSED)->count() === count($page));
    }
}
