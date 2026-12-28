<?php

namespace Modules\MasterInbox\Bulk;

use App\Conversation;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Http\Controllers\InboxController;
use Modules\MasterInbox\Services\Access;
use Symfony\Component\HttpKernel\Exception\HttpException;

/** Apply one native action at a time and account for every selection. */
class Actions
{
    const STATUSES = [
        'close' => Conversation::STATUS_CLOSED,
        'reopen' => Conversation::STATUS_ACTIVE,
        'spam' => Conversation::STATUS_SPAM,
    ];
    private $access;

    /** Share visibility and write checks with the single-ticket handlers. */
    public function __construct(Access $access)
    {
        $this->access = $access;
    }

    /** Reject malformed batches before any ticket can change. */
    public function run(array $context, $ids, $action, $target)
    {
        abort_unless(is_array($ids) && count($ids) && count($ids) <= InboxController::PAGE_SIZE, 422);
        abort_unless(is_string($action) && (isset(self::STATUSES[$action]) || in_array($action, ['assign', 'move'], true)), 422);
        if (!isset(self::STATUSES[$action])) {
            abort_unless($this->validId($target), 422);
        }
        $unique = [];
        foreach ($ids as $id) {
            abort_unless($this->validId($id) && !isset($unique[$id]), 422);
            $unique[$id] = true;
        }
        $result = ['done' => [], 'refused' => [], 'failed' => []];
        foreach (array_keys($unique) as $id) {
            try {
                // Lock and authorize inside each transaction so a stale selection cannot grant access.
                DB::transaction(function () use ($context, $id, $action, $target) {
                    $ticket = $this->access->ticket($context, $id, true, true);
                    $this->apply($context, $ticket, $action, $target);
                });
                $result['done'][] = $id;
            } catch (ModelNotFoundException | HttpException $e) {
                $result['refused'][] = $id;
            } catch (\Throwable $e) {
                // A failed Core hook must not roll back other tickets or leak details to the requester.
                $result['failed'][] = $id;
                if (app()->bound(\Illuminate\Contracts\Debug\ExceptionHandler::class)) {
                    report($e);
                } else {
                    throw $e;
                }
            }
        }
        return $result;
    }

    /** Keep decimal form IDs canonical before using them as keys. */
    private function validId($id)
    {
        return (is_string($id) || is_int($id)) && preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id);
    }

    /** Leave counters, activity lines and assignment side effects to FreeScout. */
    private function apply(array $context, Conversation $ticket, $action, $target)
    {
        $actor = auth()->user();
        if ($action === 'move') {
            $ticket->moveToMailbox($this->access->destination($context, $ticket, $target), $actor);
        } elseif ($action === 'assign') {
            $person = $this->access->assignee($ticket, $target);
            if ($ticket->user_id != $person->id) {
                $ticket->changeUser($person->id, $actor);
            }
        } else {
            $status = self::STATUSES[$action];
            abort_unless(isset(Conversation::$statuses[$status]), 422);
            if ($ticket->status != $status) {
                $ticket->changeStatus($status, $actor);
            }
        }
    }
}
