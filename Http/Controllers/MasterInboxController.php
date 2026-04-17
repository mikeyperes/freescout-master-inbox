<?php

namespace Modules\MasterInbox\Http\Controllers;

use App\Conversation;
use App\Mailbox;
use App\Thread;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class MasterInboxController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user || !$user->isAdmin()) {
            abort(403);
        }

        // ── Status filter ──
        $statusFilter  = $request->get('status', 'inbox');
        $mailboxFilter = $request->get('mailbox', '');
        $allMailboxes  = Mailbox::orderBy('name')->get();
        $search        = trim((string) $request->get('q', ''));

        $isDrafts = ($statusFilter === 'drafts');
        // "Sent" = conversations that have at least one outgoing team reply
        $isSent   = ($statusFilter === 'sent');

        // Status → conversation.status mapping (not used for drafts or sent)
        $statusMap = [
            'inbox'   => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING],
            'closed'  => [Conversation::STATUS_CLOSED],
            'spam'    => [Conversation::STATUS_SPAM],
            'all'     => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING, Conversation::STATUS_CLOSED, Conversation::STATUS_SPAM],
            // legacy aliases
            'open'    => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING],
            'active'  => [Conversation::STATUS_ACTIVE],
            'pending' => [Conversation::STATUS_PENDING],
        ];

        // ── Base query ──
        if ($isDrafts) {
            // Conversations with at least one draft thread
            $query = Conversation::where('conversations.state', Conversation::STATE_PUBLISHED)
                ->whereExists(function ($q) {
                    $q->from('threads')
                      ->whereColumn('threads.conversation_id', 'conversations.id')
                      ->where('threads.state', Thread::STATE_DRAFT);
                });
        } elseif ($isSent) {
            // Conversations where the team has sent at least one outgoing reply
            $query = Conversation::where('conversations.state', Conversation::STATE_PUBLISHED)
                ->whereExists(function ($q) {
                    $q->from('threads')
                      ->whereColumn('threads.conversation_id', 'conversations.id')
                      ->where('threads.type', Thread::TYPE_MESSAGE)
                      ->where('threads.source_via', Thread::PERSON_USER)
                      ->where('threads.state', Thread::STATE_PUBLISHED);
                });
        } else {
            $query = Conversation::where('state', Conversation::STATE_PUBLISHED);
            if (isset($statusMap[$statusFilter])) {
                $query->whereIn('status', $statusMap[$statusFilter]);
            } else {
                $query->whereIn('status', $statusMap['inbox']);
                $statusFilter = 'inbox';
            }
        }

        // ── Mailbox filter ──
        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $query->where('conversations.mailbox_id', (int) $mailboxFilter);
        }

        // ── Search ──
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('conversations.subject', 'LIKE', '%' . $search . '%')
                  ->orWhere('conversations.customer_email', 'LIKE', '%' . $search . '%')
                  ->orWhere('conversations.number', '=', (int) $search);
            });
        }

        // ── Ordering ──
        $query->orderBy('conversations.last_reply_at', 'desc');

        // ── Paginate ──
        $conversations = $query->paginate(50);

        // ── Bulk preload relations ──
        Conversation::loadUsers($conversations);
        Conversation::loadCustomers($conversations);
        Conversation::loadMailboxes($conversations);

        // ── Status counts ──
        $baseConv = Conversation::where('state', Conversation::STATE_PUBLISHED);
        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $baseConv->where('mailbox_id', (int) $mailboxFilter);
        }
        if ($search) {
            $baseConv->where(function ($q) use ($search) {
                $q->where('subject', 'LIKE', '%' . $search . '%')
                  ->orWhere('customer_email', 'LIKE', '%' . $search . '%')
                  ->orWhere('number', '=', (int) $search);
            });
        }

        // Drafts count
        $draftsCount = Conversation::where('conversations.state', Conversation::STATE_PUBLISHED)
            ->whereExists(function ($q) {
                $q->from('threads')
                  ->whereColumn('threads.conversation_id', 'conversations.id')
                  ->where('threads.state', Thread::STATE_DRAFT);
            });
        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $draftsCount->where('conversations.mailbox_id', (int) $mailboxFilter);
        }

        // Sent count
        $sentCount = Conversation::where('conversations.state', Conversation::STATE_PUBLISHED)
            ->whereExists(function ($q) {
                $q->from('threads')
                  ->whereColumn('threads.conversation_id', 'conversations.id')
                  ->where('threads.type', Thread::TYPE_MESSAGE)
                  ->where('threads.source_via', Thread::PERSON_USER)
                  ->where('threads.state', Thread::STATE_PUBLISHED);
            });
        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $sentCount->where('conversations.mailbox_id', (int) $mailboxFilter);
        }

        $statusCounts = [
            'inbox'  => (clone $baseConv)->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])->count(),
            'sent'   => $sentCount->count(),
            'closed' => (clone $baseConv)->where('status', Conversation::STATUS_CLOSED)->count(),
            'spam'   => (clone $baseConv)->where('status', Conversation::STATUS_SPAM)->count(),
            'drafts' => $draftsCount->count(),
        ];
        $statusCounts['all'] = (clone $baseConv)->count();

        // ── Mailbox color palette ──
        $palette = ['#2196F3', '#4CAF50', '#FF9800', '#9C27B0', '#F44336', '#00BCD4', '#795548', '#607D8B', '#E91E63', '#3F51B5'];
        $mailboxColors = [];
        foreach ($allMailboxes as $i => $mb) {
            $mailboxColors[$mb->id] = $palette[$i % count($palette)];
        }

        return view('masterinbox::index', compact(
            'conversations', 'allMailboxes', 'mailboxColors',
            'statusFilter', 'mailboxFilter', 'statusCounts', 'search'
        ));
    }
}
