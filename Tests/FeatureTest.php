<?php

namespace Modules\MasterInbox\Tests;

use App\Conversation;
use App\Folder;
use App\Mailbox;
use App\User;
use Illuminate\Support\Facades\DB;

/** Share only synthetic identities, large lists and switch setup between feature suites. */
abstract class FeatureTest
{
    protected $base;
    protected $admin;
    protected $restricted;
    protected $mailbox;
    protected $other;
    protected $own;
    protected $outside;

    /** Locate fixtures by role and relationship, never by installed identity. */
    protected function start(BaseTest $base)
    {
        $this->base = $base;
        $this->admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        auth()->setUser($this->admin);
        $this->mailbox = Mailbox::findOrFail(Folder::first()->mailbox_id);
        $this->restricted = $this->mailbox->users()->get()->first(fn($user) => $user->canSeeOnlyAssignedConversations());
        $this->other = Mailbox::where('id', '!=', $this->mailbox->id)->get()
            ->first(fn($mailbox) => $mailbox->isActive() && !$mailbox->userHasAccess($this->restricted->id));
        $this->own = Conversation::where('mailbox_id', $this->mailbox->id)->where('user_id', $this->restricted->id)
            ->where('state', Conversation::STATE_PUBLISHED)->firstOrFail();
        $this->outside = Conversation::where('mailbox_id', $this->other->id)->firstOrFail();
    }

    /** Use the real settings endpoint for every switch change. */
    protected function switches(array $values)
    {
        $this->base->visit('/master-inbox/settings', 'POST', ['landing' => '0'] + $values);
    }

    /** Grow the isolated database without making the test runner hold all its rows. */
    protected function large()
    {
        DB::statement("WITH RECURSIVE series(n) AS (SELECT 1 UNION ALL SELECT n+1 FROM series WHERE n<10000)
            INSERT INTO conversations (user_id, mailbox_id, state, status, last_reply_from, created_at)
            SELECT ?, ?, ?, ?, ?, CURRENT_TIMESTAMP FROM series", [
                $this->admin->id, $this->mailbox->id, Conversation::STATE_PUBLISHED,
                Conversation::STATUS_ACTIVE, Conversation::PERSON_CUSTOMER,
            ]);
    }
}
