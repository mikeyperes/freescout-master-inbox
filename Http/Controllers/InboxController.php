<?php

namespace Modules\MasterInbox\Http\Controllers;

use App\Conversation;
use App\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Pagination\LengthAwarePaginator;
use Modules\MasterInbox\Services\Access;
use Modules\MasterInbox\Services\FolderQuery;
use Modules\MasterInbox\Services\Listing;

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
        // Summary: counts the open tickets of each mailbox before anything else of this page.
        // Issue: counted later, for the folder column, it asked every module for its columns again, and those then dropped what they had
        // loaded for the page: one read for each card in place of one for all.
        // Solution: the count is kept for the request, so asking first leaves the page's own call the last one.
        // Test: the Ticket tags module's ScaleTest, "50 badges in one relationship read", and Screen/ScreenTest, "asked for columns again".
        app(\Modules\MasterInbox\Entry\Counts::class)->visible();
        $extensions = $listing->extensions($context);
        $params = $listing->parameters($request, $context, $extensions);
        $status = $params['status'];
        $extensions['columns'] = $listing->columns($extensions, $params);
        [$query, $folders, $counts] = app(FolderQuery::class)->build(
            $access->newScopedConversationQuery($context), $context, $params, $extensions
        );
        $total = $counts[$status] ?? (clone $query)->count();
        $listing->sort($query, $params, $extensions['columns']);
        $page = (int)$request->input('page', 1);
        $rows = $query->forPage($page, self::PAGE_SIZE)->get();
        Conversation::loadUsers($rows);
        Conversation::loadCustomers($rows);
        Conversation::loadMailboxes($rows);
        $this->decorateConversations($rows);
        // Summary: let extensions read one authorized page before rendering any rows.
        // Issue: View As skips bulk actions and refresh can render rows before the panel.
        // Solution: announce the decorated collection here, once for both index and refresh.
        // Test: PageLoadedTest checks event count, ordering and scope on both routes.
        \Eventy::action('masterinbox.page_loaded', $rows, $context);
        $conversations = new LengthAwarePaginator($rows, $total, self::PAGE_SIZE, $page, [
            'path' => route('master_inbox.index'),
        ]);
        $conversations->appends($params);

        $staff = $authUser->isAdmin()
            ? User::where('type', User::TYPE_USER)->where('status', User::STATUS_ACTIVE)
                ->orderBy('first_name')->orderBy('last_name')->get()
            : collect();
        $bulk = $context['view_as_id'] ? [] : \Eventy::filter('masterinbox.bulk_actions', [], $context, $rows);
        $data = app(\Modules\MasterInbox\Refresh\Presenter::class)->prepare([
            'context' => $context, 'params' => $params, 'staff' => $staff,
            'folders' => $folders, 'counts' => $counts, 'extensions' => $extensions,
            'columns' => Listing::COLUMNS + array_map(function ($column) {
                return $column['label'];
            }, $extensions['columns']),
            'bulk' => $bulk, 'conversations' => $conversations,
        ]);
        if (\Modules\MasterInbox\Services\Features::enabled('refresh')) {
            $data['snapshot'] = app(\Modules\MasterInbox\Refresh\Snapshot::class)->capture($data);
        }
        return view('masterinbox::screen.page', $data);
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

    /** Decorate just one page of tickets. */
    protected function decorateConversations($conversations)
    {
        foreach ($conversations as $conversation) {
            $this->decorateConversation($conversation);
        }
    }

    /** Preserve the personal five-day attention rule and last-reply labels. The reading pane marks its ticket in the same way. */
    public function decorateConversation($conversation)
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
