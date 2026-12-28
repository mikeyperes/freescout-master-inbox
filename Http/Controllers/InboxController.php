<?php

namespace Modules\MasterInbox\Http\Controllers;

use App\Conversation;
use App\Thread;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\MasterInbox\Services\Listing;
use Modules\MasterInbox\Services\Access;

/** Serve the current user's authorized inbox. */
class InboxController extends Controller
{
    const PAGE_SIZE = 50;
    const STATE_TABLE = 'master_inbox_user_states';
    const NEEDS_ATTENTION_AFTER_DAYS = 5;
    const HIDE_FLAG_DAYS = 5;

    /** Build the list and counts from one common, permission-scoped query. */
    public function index(Request $request, Access $access, Listing $listing)
    {
        $authUser = auth()->user();
        $context = $access->resolveViewContext($request);
        $extensions = $listing->extensions($context);
        $params = $listing->parameters($request, $context, $extensions);
        $status = $params['status'];
        $base = $access->newScopedConversationQuery($context);
        if (isset($params['mailbox'])) {
            $base->where('conversations.mailbox_id', (int)$params['mailbox']);
        }
        $this->applySearch($base, $params['q'] ?? '');
        foreach ($params['filters'] ?? [] as $key => $value) {
            $listing->constrain($base, $extensions['filters'][$key], $value, $context);
        }

        $folders = Listing::FOLDERS;
        $counts = $this->buildStatusCounts(clone $base);
        $query = clone $base;
        foreach ($extensions['folders'] as $key => $folder) {
            $folders[$key] = $folder['label'];
            $subset = clone $base;
            $listing->constrain($subset, $folder, $key, $context);
            $counts[$key] = (clone $subset)->count();
            if ($status === $key) {
                $query = $subset;
            }
        }
        if (!isset($extensions['folders'][$status])) {
            $this->applyStatusFilter($query, $status);
        }
        $total = $counts[$status] ?? (clone $query)->count();
        $listing->sort($query, $params, $extensions['columns']);
        $page = (int)$request->input('page', 1);
        $rows = $query->forPage($page, self::PAGE_SIZE)->get();
        Conversation::loadUsers($rows);
        Conversation::loadCustomers($rows);
        Conversation::loadMailboxes($rows);
        $this->decorateConversations($rows);
        $conversations = new LengthAwarePaginator($rows, $total, self::PAGE_SIZE, $page, [
            'path' => route('master_inbox.index'),
        ]);
        $conversations->appends($params);

        $staff = $authUser->isAdmin()
            ? User::where('type', User::TYPE_USER)->where('status', User::STATUS_ACTIVE)
                ->orderBy('first_name')->orderBy('last_name')->get()
            : collect();
        $bulk = $context['view_as_id'] ? [] : \Eventy::filter('masterinbox.bulk_actions', [], $context, $rows);
        return view('masterinbox::inbox', [
            'context' => $context, 'params' => $params, 'staff' => $staff,
            'folders' => $folders, 'counts' => $counts, 'extensions' => $extensions,
            'columns' => Listing::COLUMNS + array_map(function ($column) {
                return $column['label'];
            }, $extensions['columns']),
            'bulk' => $bulk, 'conversations' => $conversations,
        ]);
    }

    /** Dismiss an old attention flag only for the current user. */
    public function hideNeedsAttention($conversationId, Request $request)
    {
        $authUser = auth()->user();
        if (!$authUser) {
            return response()->json(['error' => __('Unauthorized')], 401);
        }

        $context = app(Access::class)->resolveViewContext($request);
        $conversation = app(Access::class)->ticket($context, $conversationId, true);
        $this->decorateConversation($conversation);
        if (!$conversation->mi_needs_attention) {
            return response()->json(['error' => __('This conversation does not currently need attention.')], 422);
        }

        $now = now();
        $hiddenUntil = $now->copy()->addDays(self::HIDE_FLAG_DAYS);
        DB::table(self::STATE_TABLE)->updateOrInsert(
            ['user_id' => $authUser->id, 'conversation_id' => $conversation->id],
            ['needs_attention_hidden_until' => $hiddenUntil, 'updated_at' => $now]
        );

        return response()->json([
            'success' => true,
            'hidden_until' => $this->formatHiddenUntil($hiddenUntil, $context['state_user']),
        ]);
    }

    /** Scope the selected built-in folder, including existing deep-link aliases. */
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

    /** Search subjects, previews, contacts and recipient headers in the scoped query. */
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
                if (Conversation::numberFieldName() === 'id') {
                    $searchQuery->orWhere('conversations.id', '=', (int)$search);
                }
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

    /** Count all built-in folders in one scan, sharing the draft existence check. */
    protected function buildStatusCounts($query)
    {
        $prefix = DB::getTablePrefix();
        $threads = $prefix.'threads';
        $table = $prefix.'conversations';
        $result = $query->toBase()->select([])
            ->selectRaw("COUNT(*) AS total,
                COUNT(CASE WHEN status IN (?, ?) THEN 1 END) AS inbox,
                COUNT(CASE WHEN last_reply_from = ? THEN 1 END) AS responded,
                COUNT(CASE WHEN status = ? THEN 1 END) AS closed,
                COUNT(CASE WHEN status = ? THEN 1 END) AS spam,
                COUNT(CASE WHEN EXISTS (SELECT 1 FROM {$threads}
                    WHERE {$threads}.conversation_id = {$table}.id AND {$threads}.state = ?)
                    THEN 1 END) AS drafts", [
                Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING, Conversation::PERSON_USER,
                Conversation::STATUS_CLOSED, Conversation::STATUS_SPAM, Thread::STATE_DRAFT,
            ])->first();
        $counts = (array)$result;
        $counts['all'] = $counts['total'];
        unset($counts['total']);
        return $counts;
    }

    /** Decorate just one page of tickets. */
    protected function decorateConversations($conversations)
    {
        foreach ($conversations as $conversation) {
            $this->decorateConversation($conversation);
        }
    }

    /** Preserve the personal five-day attention rule and last-reply labels. */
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

    /** Show the dismissal expiry in the user’s timezone. */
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
}
