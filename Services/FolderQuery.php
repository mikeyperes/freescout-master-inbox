<?php

namespace Modules\MasterInbox\Services;

use App\Conversation;
use App\Thread;
use Illuminate\Support\Facades\DB;
use Modules\MasterInbox\Extensions\Exclusions;

/** Build folder rows, badges and bulk selections from the same scoped predicates. */
class FolderQuery
{
    private $listing;
    private $exclusions;

    /** Share filter grouping and exception handling across every list surface. */
    public function __construct(Listing $listing, Exclusions $exclusions)
    {
        $this->listing = $listing;
        $this->exclusions = $exclusions;
    }

    /** Count built-ins in one scan and each additional folder from its own row query. */
    public function build($base, array $context, array $params, array $extensions)
    {
        $this->filter($base, $context, $params, $extensions);
        $folders = Listing::FOLDERS;
        $query = clone $base;
        $this->exclusions->apply($query, $extensions['exclusions'], $context);
        $counts = $this->buildStatusCounts(clone $query);
        foreach ($extensions['folders'] as $key => $folder) {
            $folders[$key] = $folder['label'];
            $subset = clone $base;
            $this->additional($subset, $key, $context, $extensions);
            $counts[$key] = (clone $subset)->count();
            if ($params['status'] === $key) {
                $query = $subset;
            }
        }
        if (!isset($extensions['folders'][$params['status']])) {
            $this->applyStatusFilter($query, $params['status']);
        }
        return [$query, $folders, $counts];
    }

    /** Reapply the actual selected folder on a locked ticket, including its exclusion exception. */
    public function selection(array $context, array $params, array $extensions)
    {
        return function ($query) use ($context, $params, $extensions) {
            if (isset($extensions['folders'][$params['status']])) {
                $this->filter($query, $context, $params, $extensions);
                $this->additional($query, $params['status'], $context, $extensions);
            } else {
                $this->exclusions->apply($query, $extensions['exclusions'], $context);
                $this->criteria($query, $context, $params, $extensions);
            }
        };
    }

    /** Apply each exclusion unless this specific registered folder owns its exception. */
    private function additional($query, $key, $context, $extensions)
    {
        $this->exclusions->apply($query, $extensions['exclusions'], $context, $key);
        $this->listing->constrain($query, $extensions['folders'][$key], $key, $context);
    }

    /** Reuse built-in status, search and filter predicates for saved criteria. */
    public function criteria($query, $context, $params, $extensions)
    {
        $this->filter($query, $context, $params, $extensions);
        $this->applyStatusFilter($query, $params['status']);
    }

    /** Keep every filter within the already authorized query. */
    private function filter($query, $context, $params, $extensions)
    {
        if (isset($params['mailbox'])) {
            $query->where('conversations.mailbox_id', (int)$params['mailbox']);
        }
        $this->applySearch($query, $params['q'] ?? '');
        foreach ($params['filters'] ?? [] as $key => $value) {
            $this->listing->constrain($query, $extensions['filters'][$key], $value, $context);
        }
    }

    /** Scope the selected built-in folder, including existing deep-link aliases. */
    private function applyStatusFilter($query, $statusFilter)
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
    private function applySearch($query, $search)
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
    private function buildStatusCounts($query)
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
}
