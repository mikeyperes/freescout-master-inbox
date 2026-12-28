<?php

namespace Modules\MasterInbox\Services;

use App\Conversation;
use App\Mailbox;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Keep reads and writes inside the same mailbox and assignment limits. */
class Access
{
    /** Resolve only the signed-in user or an active, administrator-selected staff member. */
    public function resolveViewContext(Request $request)
    {
        $authUser = auth()->user();
        abort_unless($authUser && $authUser->isActive(), 403);
        $raw = $request->input('view_as', $request->session()->get('masterinbox_view_as', 0));
        abort_unless(is_scalar($raw) && preg_match('/^(0|[1-9][0-9]{0,9})$/D', (string)$raw), 422);
        abort_if($raw && !$authUser->isAdmin(), 403);
        $viewAsId = 0;
        $viewAsUser = null;

        if ($authUser->isAdmin()) {
            $viewAsId = (int) $raw;
            if ($viewAsId) {
                $viewAsUser = User::where('type', User::TYPE_USER)
                    ->where('status', '!=', User::STATUS_DELETED)
                    ->find($viewAsId);

                if (!$viewAsUser || !$viewAsUser->isActive()) {
                    abort(404);
                }
            }
        }

        $allMode = $authUser->isAdmin() && !$viewAsUser;
        $effectiveUser = $viewAsUser ?: $authUser;
        // Summary: include both sources of restricted visibility.
        // Issue: Core checks its own permission while AssignedOnly publishes a separate list.
        // Solution: apply either restriction before rows, counts or tickets can be obtained.
        $restricted = explode(',', (string) config('app.show_only_assigned_conversations', ''));
        $assignedOnly = !$effectiveUser->isAdmin() && ($effectiveUser->canSeeOnlyAssignedConversations()
            || in_array((string)$effectiveUser->id, $restricted, true));

        return [
            'all_mode' => $allMode,
            'effective_user' => $effectiveUser,
            'state_user' => $effectiveUser,
            'assigned_only' => $assignedOnly,
            'view_as_user' => $viewAsUser,
            'view_as_id' => $viewAsUser ? $viewAsUser->id : 0,
            'mailboxes' => $this->resolveVisibleMailboxes($effectiveUser, $allMode),
        ];
    }

    /** Keep hidden and archived mailboxes out of staff views. */
    protected function resolveVisibleMailboxes(User $effectiveUser, $allMode)
    {
        if ($allMode || $effectiveUser->isAdmin()) {
            return Mailbox::orderBy('name')->get()->values();
        }

        return $effectiveUser->mailboxesCanViewWithSettings(false)
            ->filter(function ($mailbox) {
                return empty($mailbox->hide);
            })
            ->sortBy('name')
            ->values();
    }

    /** Apply the same user-specific state and visibility rules before any filtering. */
    public function newScopedConversationQuery(array $context)
    {
        $query = Conversation::select('conversations.*')
            ->addSelect(DB::raw('mi_state.needs_attention_hidden_until as mi_hidden_until'))
            ->leftJoin('master_inbox_user_states as mi_state', function ($join) use ($context) {
                $join->on('mi_state.conversation_id', '=', 'conversations.id')
                    ->where('mi_state.user_id', '=', $context['state_user']->id);
            })
            ->where('conversations.state', Conversation::STATE_PUBLISHED);

        if (!$context['all_mode']) {
            $visibleMailboxIds = $context['mailboxes']->pluck('id')->map(function ($id) {
                return (int) $id;
            })->all();

            if (empty($visibleMailboxIds)) {
                return $query->whereRaw('0 = 1');
            }

            $query->whereIn('conversations.mailbox_id', $visibleMailboxIds);

            if ($context['assigned_only']) {
                $userId = $context['effective_user']->id;
                $query->where(function ($scopedQuery) use ($userId) {
                    $scopedQuery->where('conversations.created_by_user_id', $userId)
                        ->orWhere(function ($assignment) use ($userId) {
                            // AssignedOnly adds followers to the same condition used by Core folders.
                            if (!\Eventy::filter('folder.only_assigned_condition', false, $assignment, $userId)) {
                                $assignment->where('conversations.user_id', $userId);
                            }
                        });
                });
            }
        }

        return $query;
    }

    /** Recheck Core permissions after resolving a scoped ticket. */
    public function ticket(array $context, $id, $write = false)
    {
        abort_unless(is_scalar($id) && preg_match('/^[1-9][0-9]{0,9}$/D', (string)$id), 422);
        abort_if($write && ($context['view_as_id'] || request()->session()->get('masterinbox_view_as')), 403);
        $ticket = $this->newScopedConversationQuery($context)->where('conversations.id', $id)->firstOrFail();
        $users = $context['view_as_id'] ? [$context['effective_user'], auth()->user()] : [auth()->user()];
        foreach ($users as $user) {
            abort_unless($user->can($write ? 'update' : 'view', $ticket), 404);
        }
        return $ticket;
    }
}
