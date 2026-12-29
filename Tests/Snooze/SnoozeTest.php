<?php

namespace Modules\MasterInbox\Tests\Snooze;

use App\Thread;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Tests\BaseTest;
use Modules\MasterInbox\Tests\FeatureTest;

/** Verify per-person deadlines and customer-thread wakeups on synthetic tickets. */
class SnoozeTest extends FeatureTest
{
    /** Exercise the actual routes and complementary list scopes. */
    public function run(BaseTest $base)
    {
        $this->start($base);
        $path = '/master-inbox/snooze/'.$this->own->id;
        $post = fn($until) => $base->visit($path, 'POST', ['until' => $until]);
        $future = now()->addDay()->format('Y-m-d\TH:i');
        $base->denied('disabled route', 404, fn() => $post($future));
        $base->check('no disabled controls', !str_contains($base->visit('/master-inbox')->getContent(), 'mi-pick-snooze'));
        $this->switches(['snooze' => '1', 'views' => '1']);
        $base->visit('/master-inbox?view_as='.$this->restricted->id);
        $base->denied('read only', 403, fn() => $post($future));
        $base->visit('/master-inbox?view_as=0');
        auth()->setUser($this->restricted);
        $base->denied('outside scope', 404, fn() => $base->visit('/master-inbox/snooze/'.$this->outside->id, 'POST', ['until' => $future]));
        foreach (['bad', now()->subDay()->format('Y-m-d\TH:i'), []] as $bad) {
            $base->denied('bad date', 422, fn() => $post($bad));
        }
        $base->visit('/master-inbox/hide-needs-attention/'.$this->own->id, 'POST');
        $before = $base->listing()['counts'];
        $post($future);
        $sleep = $base->listing(['status' => 'snoozed']);
        $base->check('rows and counts agree', $sleep['conversations']->first()->id === $this->own->id && $sleep['counts']['snoozed'] === 1
            && $sleep['counts']['all'] === $before['all'] - 1 && $sleep['counts']['waiting_us'] === $before['waiting_us'] - 1);
        $base->check('wake control', str_contains($base->visit('/master-inbox?status=snoozed')->getContent(), 'Unsnooze'));
        $html = $base->visit('/master-inbox?status=snoozed')->getContent();
        $base->check('deadline on the card, and one list of times for every card', str_contains($html, 'class="mi-until"') && str_contains($html, 'Until ')
            && substr_count($html, 'id="mi-pick-snooze"') === 1 && str_contains($base->visit('/master-inbox')->getContent(), 'data-mi-pick="snooze"'));
        $pane = app(\Modules\MasterInbox\Snooze\Service::class);
        $context = app(\Modules\MasterInbox\Services\Access::class)->resolveViewContext(request());
        $asleep = fn() => $pane->until($context, app(\Modules\MasterInbox\Services\Access::class)->ticket($context, $this->own->id));
        $base->check('the pane knows the deadline', $asleep() && $asleep()->format('Y-m-d\TH:i') === $future);
        auth()->setUser($this->admin);
        $base->check('other user unaffected', $base->listing()['counts']['snoozed'] === 0);
        auth()->setUser($this->restricted);
        $post('wake');
        $base->check('and that it is awake again', $asleep() === null);
        $base->check('manual wake retains dismissal', $base->listing()['counts'] === $before
            && DB::table('master_inbox_user_states')->whereNotNull('needs_attention_hidden_until')->exists());
        $post($future);
        DB::table('master_inbox_user_states')->update(['snoozed_until' => now()->subMinute()]);
        $base->check('deadline restores list', $base->listing()['counts'] === $before);
        $post($future);
        foreach ([Thread::TYPE_NOTE, Thread::TYPE_CUSTOMER] as $type) {
            DB::table('threads')->insert(['conversation_id' => $this->own->id, 'state' => Thread::STATE_PUBLISHED, 'type' => $type]);
            $base->check('only customer reply wakes', $base->listing()['counts']['snoozed'] === (int)($type !== Thread::TYPE_CUSTOMER));
        }
        $post($future);
        $this->large();
        $base->check('large list excludes existing replies from wake', $base->listing()['counts']['snoozed'] === 1);
    }
}
