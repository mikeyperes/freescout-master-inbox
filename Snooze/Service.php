<?php

namespace Modules\MasterInbox\Snooze;

use App\Thread;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Services\Access;

/** Persist a deadline in the actor's timezone independently of Hide Flag. */
class Service
{
    /** Reject invalid local times, including skipped daylight-saving minutes. */
    private function deadline($value, $actor)
    {
        abort_unless(is_string($value) && preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/D', $value), 422);
        $format = 'Y-m-d\TH:i';
        $date = \DateTimeImmutable::createFromFormat('!'.$format, $value, new \DateTimeZone($actor->timezone ?: config('app.timezone')));
        abort_unless($date && $date->format($format) === $value && $date->getTimestamp() > time(), 422);
        return $date->setTimezone(new \DateTimeZone(config('app.timezone')))->format('Y-m-d H:i:s');
    }

    /** Lock the ticket while recording the last customer thread and deadline. */
    public function change(array $context, $id, $value)
    {
        $until = $value === 'wake' ? null : $this->deadline($value, auth()->user());
        DB::transaction(function () use ($context, $id, $until) {
            $ticket = app(Access::class)->ticket($context, $id, true, true);
            $latest = $until ? Thread::where('conversation_id', $ticket->id)->where('type', Thread::TYPE_CUSTOMER)
                ->where('state', Thread::STATE_PUBLISHED)->max('id') : 0;
            DB::table('master_inbox_user_states')->updateOrInsert(
                ['user_id' => auth()->id(), 'conversation_id' => $ticket->id],
                ['snoozed_until' => $until, 'snoozed_after_thread' => (int)$latest, 'updated_at' => now()]
            );
        });
    }
}
