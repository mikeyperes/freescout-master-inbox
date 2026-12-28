<?php

namespace Modules\MasterInbox\Services;

use Illuminate\Http\Request;
use Modules\MasterInbox\Extensions\Exclusions;
use Modules\MasterInbox\Filters\Controller as FilterController;
use Modules\MasterInbox\Filters\Fields;
use Modules\MasterInbox\Views\Catalog;
use Modules\MasterInbox\Views\Waiting;

/** Describe list controls and apply trusted extensions inside the access scope. */
class Listing
{
    const COLUMNS = [
        'mailbox' => 'Mailbox', 'customer' => 'Customer', 'conversation' => 'Conversation',
        'assigned' => 'Assigned', 'status' => 'Status', 'activity' => 'Last Activity',
    ];
    const FOLDERS = [
        'inbox' => 'Inbox', 'responded' => 'Responded', 'closed' => 'Closed',
        'drafts' => 'Drafts', 'spam' => 'Spam', 'all' => 'All Mail',
    ];

    /** Read only registered keys and keep query strings bounded. */
    public function parameters(Request $request, array $context, array $extensions)
    {
        $params = [
            'status' => 'all', 'sort' => 'activity', 'direction' => 'desc',
            'mailbox' => '', 'q' => '', 'page' => 1,
        ];
        foreach ($params as $key => $default) {
            // Summary: preserve the unfiltered inbox when the search form is empty.
            // Issue: FreeScout turns blank form values into null, which failed scalar validation.
            // Solution: normalize only optional blanks, retaining strict checks for arrays and sort keys.
            $value = $request->input($key, $default);
            if ($value === null && $default === '') {
                $value = '';
            }
            abort_unless(is_scalar($value) && mb_strlen((string)$value) <= 200, 422);
            $params[$key] = trim((string)$value);
        }
        if ($params['status'] === 'sent') {
            $params['status'] = 'responded';
        }
        abort_unless(isset(self::FOLDERS[$params['status']]) || isset($extensions['folders'][$params['status']])
            || in_array($params['status'], ['open', 'pending', 'active'], true), 422);
        abort_unless(isset(self::COLUMNS[$params['sort']]) || isset($extensions['columns'][$params['sort']]['sort']), 422);
        abort_unless(in_array($params['direction'], ['asc', 'desc'], true), 422);
        abort_unless(preg_match('/^[1-9][0-9]{0,6}$/D', $params['page']), 422);
        if ($params['mailbox'] !== '') {
            abort_unless(ctype_digit($params['mailbox']), 422);
            abort_unless($context['mailboxes']->contains('id', (int)$params['mailbox']), 404);
        }
        $params['filters'] = app(FilterController::class)->values($request, $extensions['filters']);
        if (!$params['filters']) {
            unset($params['filters']);
        }
        if ($context['view_as_id']) {
            $params['view_as'] = $context['view_as_id'];
        }
        unset($params['page']);
        return array_filter($params, function ($value) {
            return $value !== '';
        });
    }

    /** Let enabled modules register column, filter and folder definitions. */
    public function extensions(array $context, $includeViews = true)
    {
        $result = [];
        foreach (['columns', 'filters', 'folders'] as $kind) {
            $result[$kind] = \Eventy::filter('masterinbox.'.$kind, [], $context);
            foreach ($result[$kind] as $key => $definition) {
                abort_unless(preg_match('/^[a-z][a-z0-9_]{0,63}$/D', $key)
                    && !isset(self::COLUMNS[$key]) && !isset(self::FOLDERS[$key])
                    && !in_array($key, ['open', 'active', 'pending', 'sent'], true)
                    && isset($definition['label']), 500);
            }
        }
        $result['filters'] = app(Fields::class)->append($result['filters'], $context);
        $result['filters'] = app(Waiting::class)->append($result['filters']);
        // Only external folders may claim an exception. Never include personal folders here.
        $result['exclusions'] = app(Exclusions::class)->definitions($context, $result['folders']);
        if ($includeViews && Features::enabled('views')) {
            $result['folders'] = app(Catalog::class)->folders($context, $result) + $result['folders'];
        }
        return $result;
    }

    /** Use the same elapsed column for a waiting filter, a preset or a personal folder. */
    public function columns(array $extensions, array $params)
    {
        $columns = $extensions['columns'];
        if (Features::enabled('views') && (isset($params['filters']['waiting'])
            || !empty($extensions['folders'][$params['status']]['waiting']))) {
            // Summary: puts how long a ticket waits right after Last Activity.
            // Issue: it stood after every column other modules add, so with Due and Tags on it was past the window's edge.
            // Solution: this page's own column comes first, whatever is added later. The style sheet makes the rest fit.
            // Test: Views/CatalogTest, "waiting time before added columns".
            $columns = ['wait_time' => ['label' => __('Waiting for'), 'value' => [app(Waiting::class), 'elapsed']]] + $columns;
        }
        return $columns;
    }

    /** Group each predicate so an extension's OR cannot widen the outer scope. */
    public function constrain($query, array $definition, $value, array $context)
    {
        $query->where(function ($group) use ($definition, $value, $context) {
            $definition['apply']($group, $value, $context);
        });
    }

    /** Join only the single relation needed for the requested order. */
    public function sort($query, array $params, array $columns)
    {
        $direction = $params['direction'];
        $key = $params['sort'];
        switch ($key) {
            case 'mailbox':
                $query->leftJoin('mailboxes', 'mailboxes.id', '=', 'conversations.mailbox_id')
                    ->orderBy('mailboxes.name', $direction);
                break;
            case 'customer':
                $query->leftJoin('customers', 'customers.id', '=', 'conversations.customer_id')
                    ->orderBy(\DB::raw("COALESCE(NULLIF(customers.first_name, ''), NULLIF(customers.last_name, ''), conversations.customer_email)"), $direction)
                    ->orderBy('customers.last_name', $direction);
                break;
            case 'conversation':
                $query->orderBy('conversations.subject', $direction);
                break;
            case 'assigned':
                $query->leftJoin('users', 'users.id', '=', 'conversations.user_id')
                    ->orderBy('users.first_name', $direction)->orderBy('users.last_name', $direction);
                break;
            case 'status':
                $query->orderBy('conversations.status', $direction);
                break;
            case 'activity':
                $query->orderBy(\DB::raw('COALESCE(conversations.last_reply_at, conversations.created_at)'), $direction);
                break;
            default:
                $query->orderBy($columns[$key]['sort'], $direction);
        }
        $query->orderBy('conversations.id', $direction);
    }
}
