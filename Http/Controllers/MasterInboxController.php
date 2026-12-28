<?php

namespace Modules\MasterInbox\Http\Controllers;

use App\Conversation;
use App\Mailbox;
use App\Thread;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class MasterInboxController extends Controller
{
    const STATE_TABLE = 'master_inbox_user_states';
    const NEEDS_ATTENTION_AFTER_DAYS = 5;
    const HIDE_FLAG_DAYS = 5;

    public function index(Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser) {
            abort(403);
        }

        $context = $this->resolveViewContext($request, $authUser);
        $statusFilter = $this->normalizeStatusFilter($request->get('status', 'inbox'));
        $search = trim((string) $request->get('q', ''));
        $mailboxFilter = $this->normalizeMailboxFilter($request->get('mailbox'), $context['mailboxes']);

        $query = $this->newScopedConversationQuery($context);
        $this->applyStatusFilter($query, $statusFilter);
        $this->applyMailboxFilter($query, $mailboxFilter);
        $this->applySearch($query, $search);
        $query->orderByRaw('COALESCE(conversations.last_reply_at, conversations.created_at) DESC');

        $conversations = $query->paginate(50);
        $conversations->appends($this->buildQueryParams($statusFilter, $mailboxFilter, $search, $context['view_as_id']));

        Conversation::loadUsers($conversations);
        Conversation::loadCustomers($conversations);
        Conversation::loadMailboxes($conversations);
        $this->decorateConversations($conversations);

        $statusCounts = $this->buildStatusCounts($context, $mailboxFilter, $search);
        $viewAsUsers = $authUser->isAdmin()
            ? User::where('type', User::TYPE_USER)
                ->where('status', '!=', User::STATUS_DELETED)
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get()
            : collect();

        $mailboxColors = $this->buildMailboxColors($context['mailboxes']);
        $allMailboxCount = Mailbox::count();
        $scopeMailboxCount = $context['mailboxes']->count();
        $scopeMatchesAdminView = $authUser->isAdmin()
            && $context['view_as_user']
            && !$context['effective_user']->canSeeOnlyAssignedConversations()
            && $scopeMailboxCount === $allMailboxCount;

        return view('masterinbox::index', [
            'conversations' => $conversations,
            'allMailboxes' => $context['mailboxes'],
            'mailboxColors' => $mailboxColors,
            'statusFilter' => $statusFilter,
            'mailboxFilter' => $mailboxFilter,
            'statusCounts' => $statusCounts,
            'search' => $search,
            'authUser' => $authUser,
            'effectiveUser' => $context['effective_user'],
            'viewAsUser' => $context['view_as_user'],
            'viewAsUsers' => $viewAsUsers,
            'viewAsId' => $context['view_as_id'],
            'allMode' => $context['all_mode'],
            'scopeMailboxCount' => $scopeMailboxCount,
            'scopeMatchesAdminView' => $scopeMatchesAdminView,
        ]);
    }

    public function hideNeedsAttention($conversationId, Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser) {
            return response()->json(['error' => __('Unauthorized')], 401);
        }

        $context = $this->resolveViewContext($request, $authUser);
        $conversation = $this->newScopedConversationQuery($context)
            ->where('conversations.id', (int) $conversationId)
            ->first();

        if (!$conversation) {
            return response()->json(['error' => __('Conversation not found')], 404);
        }

        $this->decorateConversation($conversation);
        if (!$conversation->mi_needs_attention) {
            return response()->json(['error' => __('This conversation does not currently need attention.')], 422);
        }

        $now = now();
        $hiddenUntil = $now->copy()->addDays(self::HIDE_FLAG_DAYS);
        $existingState = DB::table(self::STATE_TABLE)
            ->where('user_id', $context['state_user']->id)
            ->where('conversation_id', $conversation->id)
            ->first();

        if ($existingState) {
            DB::table(self::STATE_TABLE)
                ->where('id', $existingState->id)
                ->update([
                    'needs_attention_hidden_until' => $hiddenUntil,
                    'updated_at' => $now,
                ]);
        } else {
            DB::table(self::STATE_TABLE)->insert([
                'user_id' => $context['state_user']->id,
                'conversation_id' => $conversation->id,
                'needs_attention_hidden_until' => $hiddenUntil,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        return response()->json([
            'success' => true,
            'hidden_until' => $this->formatHiddenUntil($hiddenUntil, $context['state_user']),
        ]);
    }

    protected function resolveViewContext(Request $request, User $authUser)
    {
        $viewAsId = 0;
        $viewAsUser = null;

        if ($authUser->isAdmin()) {
            $viewAsId = (int) $request->get('view_as', 0);
            if ($viewAsId) {
                $viewAsUser = User::where('type', User::TYPE_USER)
                    ->where('status', '!=', User::STATUS_DELETED)
                    ->find($viewAsId);

                if (!$viewAsUser) {
                    abort(404);
                }
            }
        }

        $allMode = $authUser->isAdmin() && !$viewAsUser;
        $effectiveUser = $viewAsUser ?: $authUser;
        $stateUser = $viewAsUser ?: $authUser;

        return [
            'all_mode' => $allMode,
            'effective_user' => $effectiveUser,
            'state_user' => $stateUser,
            'view_as_user' => $viewAsUser,
            'view_as_id' => $viewAsUser ? $viewAsUser->id : 0,
            'mailboxes' => $this->resolveVisibleMailboxes($effectiveUser, $allMode),
        ];
    }

    protected function resolveVisibleMailboxes(User $effectiveUser, $allMode)
    {
        if ($allMode || $effectiveUser->isAdmin()) {
            return Mailbox::orderBy('name')->get()->values();
        }

        return $effectiveUser->mailboxesCanViewWithSettings(true)
            ->filter(function ($mailbox) {
                return empty($mailbox->hide);
            })
            ->sortBy('name')
            ->values();
    }

    protected function normalizeStatusFilter($statusFilter)
    {
        $statusFilter = trim((string) $statusFilter);

        if ($statusFilter === 'sent') {
            return 'responded';
        }

        $allowed = ['inbox', 'responded', 'closed', 'drafts', 'spam', 'all', 'open', 'active', 'pending'];

        return in_array($statusFilter, $allowed, true) ? $statusFilter : 'inbox';
    }

    protected function normalizeMailboxFilter($mailboxFilter, $mailboxes)
    {
        if (!$mailboxFilter || !is_numeric($mailboxFilter)) {
            return '';
        }

        $mailboxId = (int) $mailboxFilter;
        $visibleMailboxIds = $mailboxes->pluck('id')->map(function ($id) {
            return (int) $id;
        })->all();

        return in_array($mailboxId, $visibleMailboxIds, true) ? $mailboxId : '';
    }

    protected function newScopedConversationQuery(array $context)
    {
        $query = Conversation::select('conversations.*')
            ->addSelect(DB::raw('mi_state.needs_attention_hidden_until as mi_hidden_until'))
            ->leftJoin(self::STATE_TABLE . ' as mi_state', function ($join) use ($context) {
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

            if ($context['effective_user']->canSeeOnlyAssignedConversations()) {
                $userId = $context['effective_user']->id;
                $query->where(function ($scopedQuery) use ($userId) {
                    $scopedQuery->where('conversations.user_id', $userId)
                        ->orWhere('conversations.created_by_user_id', $userId)
                        ->orWhereExists(function ($followerQuery) use ($userId) {
                            $followerQuery->select(DB::raw(1))
                                ->from('followers')
                                ->whereColumn('followers.conversation_id', 'conversations.id')
                                ->where('followers.user_id', $userId);
                        });
                });
            }
        }

        return $query;
    }

    protected function applyStatusFilter($query, $statusFilter)
    {
        switch ($statusFilter) {
            case 'drafts':
                $query->whereExists(function ($draftQuery) {
                    $draftQuery->from('threads')
                        ->whereColumn('threads.conversation_id', 'conversations.id')
                        ->where('threads.state', Thread::STATE_DRAFT);
                });
                return;

            case 'responded':
                $query->where('conversations.last_reply_from', Conversation::PERSON_USER);
                return;

            case 'closed':
                $query->where('conversations.status', Conversation::STATUS_CLOSED);
                return;

            case 'spam':
                $query->where('conversations.status', Conversation::STATUS_SPAM);
                return;

            case 'all':
                $query->whereIn('conversations.status', [
                    Conversation::STATUS_ACTIVE,
                    Conversation::STATUS_PENDING,
                    Conversation::STATUS_CLOSED,
                    Conversation::STATUS_SPAM,
                ]);
                return;

            case 'active':
                $query->where('conversations.status', Conversation::STATUS_ACTIVE);
                return;

            case 'pending':
                $query->where('conversations.status', Conversation::STATUS_PENDING);
                return;

            case 'open':
            case 'inbox':
            default:
                $query->whereIn('conversations.status', [
                    Conversation::STATUS_ACTIVE,
                    Conversation::STATUS_PENDING,
                ]);
                return;
        }
    }

    protected function applyMailboxFilter($query, $mailboxFilter)
    {
        if ($mailboxFilter) {
            $query->where('conversations.mailbox_id', (int) $mailboxFilter);
        }
    }

    protected function applySearch($query, $search)
    {
        if ($search === '') {
            return;
        }

        $term = '%' . $search . '%';
        $query->where(function ($searchQuery) use ($search, $term) {
            $searchQuery->where('conversations.subject', 'LIKE', $term)
                ->orWhere('conversations.preview', 'LIKE', $term)
                ->orWhere('conversations.customer_email', 'LIKE', $term);

            if (ctype_digit($search)) {
                $searchQuery->orWhere('conversations.number', '=', (int) $search);
            }

            /* Match any thread's from/to/cc/bcc (recipient/sender headers) — catches Cc-only contacts. */
            $searchQuery->orWhereExists(function ($sub) use ($term) {
                $sub->select(\DB::raw(1))
                    ->from('threads')
                    ->whereColumn('threads.conversation_id', 'conversations.id')
                    ->where(function ($w) use ($term) {
                        $w->where('threads.from', 'LIKE', $term)
                          ->orWhere('threads.to', 'LIKE', $term)
                          ->orWhere('threads.cc', 'LIKE', $term)
                          ->orWhere('threads.bcc', 'LIKE', $term);
                    });
            });

            /* Match customer's alternate emails. */
            $searchQuery->orWhereExists(function ($sub) use ($term) {
                $sub->select(\DB::raw(1))
                    ->from('emails')
                    ->whereColumn('emails.customer_id', 'conversations.customer_id')
                    ->where('emails.email', 'LIKE', $term);
            });

            /* Match customer's first/last name and company. */
            $searchQuery->orWhereExists(function ($sub) use ($term) {
                $sub->select(\DB::raw(1))
                    ->from('customers')
                    ->whereColumn('customers.id', 'conversations.customer_id')
                    ->where(function ($w) use ($term) {
                        $w->where('customers.first_name', 'LIKE', $term)
                          ->orWhere('customers.last_name', 'LIKE', $term)
                          ->orWhere('customers.company', 'LIKE', $term);
                    });
            });
        });

    }

    protected function buildStatusCounts(array $context, $mailboxFilter, $search)
    {
        $baseQuery = $this->newScopedConversationQuery($context);
        $this->applyMailboxFilter($baseQuery, $mailboxFilter);
        $this->applySearch($baseQuery, $search);

        $counts = [];

        $counts['inbox'] = (clone $baseQuery)
            ->whereIn('conversations.status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])
            ->count();

        $counts['responded'] = (clone $baseQuery)
            ->where('conversations.last_reply_from', Conversation::PERSON_USER)
            ->count();

        $counts['closed'] = (clone $baseQuery)
            ->where('conversations.status', Conversation::STATUS_CLOSED)
            ->count();

        $counts['spam'] = (clone $baseQuery)
            ->where('conversations.status', Conversation::STATUS_SPAM)
            ->count();

        $counts['drafts'] = (clone $baseQuery)
            ->whereExists(function ($draftQuery) {
                $draftQuery->from('threads')
                    ->whereColumn('threads.conversation_id', 'conversations.id')
                    ->where('threads.state', Thread::STATE_DRAFT);
            })
            ->count();

        $counts['all'] = (clone $baseQuery)->count();

        return $counts;
    }

    protected function decorateConversations($conversations)
    {
        foreach ($conversations as $conversation) {
            $this->decorateConversation($conversation);
        }
    }

    protected function decorateConversation($conversation)
    {
        $hiddenUntil = null;
        if (!empty($conversation->mi_hidden_until)) {
            $hiddenUntil = is_string($conversation->mi_hidden_until)
                ? \Carbon\Carbon::parse($conversation->mi_hidden_until)
                : $conversation->mi_hidden_until;
        }

        $lastActivityAt = $conversation->last_reply_at ?: $conversation->created_at;
        $needsAttention = false;

        if ($lastActivityAt && in_array((int) $conversation->status, [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING], true)) {
            $needsAttention = $lastActivityAt->lt(now()->subDays(self::NEEDS_ATTENTION_AFTER_DAYS));
        }

        if ($hiddenUntil && $hiddenUntil->gt(now())) {
            $needsAttention = false;
        }

        $conversation->mi_last_activity_at = $lastActivityAt;
        $conversation->mi_hidden_until = $hiddenUntil;
        $conversation->mi_last_replied_by_team = ((int) $conversation->last_reply_from === Conversation::PERSON_USER);
        $conversation->mi_waiting_on_team = ((int) $conversation->last_reply_from === Conversation::PERSON_CUSTOMER);
        $conversation->mi_needs_attention = $needsAttention;
    }

    protected function formatHiddenUntil($date, User $user)
    {
        if (!$date) {
            return '';
        }

        $timezone = $user->timezone ?: config('app.timezone');

        return $date->copy()
            ->setTimezone($timezone)
            ->format('M j, Y g:i A');
    }

    protected function buildMailboxColors($mailboxes)
    {
        $palette = ['#2196F3', '#4CAF50', '#FF9800', '#9C27B0', '#F44336', '#00BCD4', '#795548', '#607D8B', '#E91E63', '#3F51B5'];
        $mailboxColors = [];

        foreach ($mailboxes->values() as $index => $mailbox) {
            $mailboxColors[$mailbox->id] = $palette[$index % count($palette)];
        }

        return $mailboxColors;
    }

    protected function buildQueryParams($statusFilter, $mailboxFilter, $search, $viewAsId)
    {
        $params = ['status' => $statusFilter];

        if ($mailboxFilter) {
            $params['mailbox'] = $mailboxFilter;
        }

        if ($search !== '') {
            $params['q'] = $search;
        }

        if ($viewAsId) {
            $params['view_as'] = $viewAsId;
        }

        return $params;
    }
}
