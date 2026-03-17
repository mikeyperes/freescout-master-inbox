<?php

namespace Modules\MasterInbox\Http\Controllers;

use App\Conversation;
use App\Mailbox;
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

        // ── Base query ──
        $query = Conversation::where('state', Conversation::STATE_PUBLISHED);

        // ── Status filter ──
        $statusFilter = $request->get('status', 'open');

        $statusMap = [
            'active'  => [Conversation::STATUS_ACTIVE],
            'pending' => [Conversation::STATUS_PENDING],
            'closed'  => [Conversation::STATUS_CLOSED],
            'spam'    => [Conversation::STATUS_SPAM],
            'open'    => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING],
            'all'     => [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING, Conversation::STATUS_CLOSED, Conversation::STATUS_SPAM],
        ];

        if (isset($statusMap[$statusFilter])) {
            $query->whereIn('status', $statusMap[$statusFilter]);
        } else {
            $query->whereIn('status', $statusMap['open']);
            $statusFilter = 'open';
        }

        // ── Mailbox filter ──
        $mailboxFilter = $request->get('mailbox', '');
        $allMailboxes = Mailbox::orderBy('name')->get();

        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $query->where('mailbox_id', (int) $mailboxFilter);
        }

        // ── Search ──
        $search = trim($request->get('q', ''));
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('subject', 'LIKE', '%' . $search . '%')
                  ->orWhere('customer_email', 'LIKE', '%' . $search . '%')
                  ->orWhere('number', '=', (int) $search);
            });
        }

        // ── Ordering ──
        $query->orderBy('last_reply_at', 'desc');

        // ── Paginate ──
        $conversations = $query->paginate(50);

        // ── Bulk preload relations ──
        Conversation::loadUsers($conversations);
        Conversation::loadCustomers($conversations);
        Conversation::loadMailboxes($conversations);

        // ── Status counts ──
        $baseQuery = Conversation::where('state', Conversation::STATE_PUBLISHED);
        if ($mailboxFilter && is_numeric($mailboxFilter)) {
            $baseQuery->where('mailbox_id', (int) $mailboxFilter);
        }
        if ($search) {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('subject', 'LIKE', '%' . $search . '%')
                  ->orWhere('customer_email', 'LIKE', '%' . $search . '%')
                  ->orWhere('number', '=', (int) $search);
            });
        }

        $statusCounts = [
            'open'    => (clone $baseQuery)->whereIn('status', [Conversation::STATUS_ACTIVE, Conversation::STATUS_PENDING])->count(),
            'active'  => (clone $baseQuery)->where('status', Conversation::STATUS_ACTIVE)->count(),
            'pending' => (clone $baseQuery)->where('status', Conversation::STATUS_PENDING)->count(),
            'closed'  => (clone $baseQuery)->where('status', Conversation::STATUS_CLOSED)->count(),
            'spam'    => (clone $baseQuery)->where('status', Conversation::STATUS_SPAM)->count(),
        ];
        $statusCounts['all'] = $statusCounts['active'] + $statusCounts['pending'] + $statusCounts['closed'] + $statusCounts['spam'];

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
