<?php

// Checks that FreeScout still has everything the reading pane leans on. Run it after every update of FreeScout, as the site's own user:
//
//   php Modules/MasterInbox/Tests/freescout.php            names each part that is missing and what stops working; ends with an error when one is
//   php Modules/MasterInbox/Tests/freescout.php --prove    takes each part away in turn and checks that this is noticed
//
// It reads one real ticket in the pane and one as a colleague (View As). Nothing is changed: mail, queue and live alerts are off, and the
// database is asked inside a transaction that is taken back.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$desk = dirname(__DIR__, 3);
if (function_exists('posix_geteuid') && posix_geteuid() !== fileowner($desk.'/artisan')) {
    fwrite(STDERR, "Run this as the owner of the help desk's files, so that no file of another owner stays behind.\n");
    exit(2);
}
if (!function_exists('e')) {
    /** The help desk's own version of this helper (public/index.php): unlike the framework's, it takes a missing value as an empty one. */
    function e($value, $doubleEncode = false)
    {
        return $value instanceof \Illuminate\Contracts\Support\Htmlable ? $value->toHtml() : htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8', $doubleEncode);
    }
}
require $desk.'/vendor/autoload.php';
$_SERVER = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (inbox check) Chrome/140', 'HTTPS' => 'on'] + $_SERVER;
$app = require $desk.'/bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$app->instance('request', \Illuminate\Http\Request::create('https://localhost/'));
$kernel->bootstrap();
config(['mail.driver' => 'array', 'queue.connections.check' => ['driver' => 'null'], 'queue.default' => 'check',
    'broadcasting.connections.check' => ['driver' => 'null'], 'broadcasting.default' => 'check', 'session.driver' => 'array', 'cache.default' => 'array']);

/** Every part: where it must stand, what to look for, and what a person loses without it. A "!" says that it must not be there. */
$parts = [
    // FreeScout's embedded mode (resources/views/layouts/app.blade.php, overrides/.../Routing/UrlGenerator.php).
    'x_embed' => ['page', '!navbar-static-top', "FreeScout's embedded mode is gone: its whole menu shows inside the pane"],
    'x_ parameters in links' => ['page', 'ajax-html/merge_conv?', 'addresses inside the ticket lose the pane', '~merge_conv\?[^"]*x_inbox=1~'],
    'x_ parameters in redirects' => ['redirect', 'x_inbox=1', "a ticket that FreeScout opens in another folder loses the pane"],
    'frame header' => ['headers', "frame-ancestors 'self'", 'another site could show a ticket inside itself'],
];
// Parts of the ticket page the style sheet and the script use by name (resources/views/conversations/view.blade.php and its partials).
foreach ([
    'conv-layout' => 'layout', 'conv-layout-header' => 'layout', 'conv-toolbar' => 'bar', 'conv-subject' => 'layout', 'conv-layout-customer' => 'customer', 'conv-layout-main' => 'messages',
    'conv-assignee' => 'assignee chip', 'conv-status' => 'status chip', 'conv-viewers' => 'who else is here', 'editor_bottom_toolbar' => 'row with Send', 'editor_signature' => 'signature',
    'body' => 'editor', 'cc' => 'Cc', 'bcc' => 'Bcc', 'toggle-cc' => 'Cc/Bcc link', 'after_send' => 'send menu',
] as $id => $what) {
    $parts['#'.$id] = ['page', 'id="'.$id.'"', $what.' loses its look or its use in the pane'];
}
foreach ([
    'conv-actions' => 'bar', 'conv-info' => 'chips', 'conv-subjtext' => 'subject', 'conv-numnav' => 'number and star', 'conv-reply ' => 'Reply', 'conv-add-note ' => 'Note', 'conv-forward ' => 'Forward',
    'conv-action-wrapper' => 'answer', 'conv-reply-block' => 'answer', 'form-reply' => 'answer', 'conv-reply-body' => 'editor', 'attachments-upload' => 'files', 'btn-reply-submit' => 'Send',
    'dropdown-after-send' => 'send menu', 'thread-type-' => 'messages', 'thread-message' => 'messages', 'thread-body' => 'messages', 'thread-content' => 'messages and their links',
] as $class => $what) {
    $parts['.'.trim($class)] = ['page', $class, $what.' loses its look or its use in the pane'];
}
// Hooks: what this module or another prints through each must be on the page.
foreach ([
    'layout.head' => ['css/pane.css', 'the look of the pane'], 'body.class' => ['mi-inner', 'the look of the pane'], 'layout.body_bottom' => ['js/ticket.js', 'the link between ticket and inbox'],
    'conversation.get_action_buttons' => ['conv-forward conv-action', 'Forward and Move in the bar'], 'conversation.action_buttons' => ['data-mi-leave', "the inbox's own actions"],
    'conversation.append_action_buttons' => ['data-mi-whole><i', 'the entries of the inbox in the menu'], 'conversation.convinfo.prepend' => ['mi-in-box', 'the mailbox chip'],
    'conversation.after_subject_block' => ['id="mi-ticket"', 'the link between ticket and inbox'], 'conv_editor.editor_toolbar_prepend' => ['check-compose_actions', 'the place beside Send for other modules'],
    'reply_form.after' => ['check-reply_form.after', "AI Assist's panel and the signature toolbar"], 'conversation.after_threads' => ['check-conversation.after_threads', 'what modules print under the messages'],
    'javascript' => ['check-javascript', 'the voice recorder and what modules add to the editor'],
] as $hook => list($mark, $what)) {
    $parts['hook '.$hook] = ['page', $mark, $what.' is missing in the pane'];
}
// FreeScout's own script (public/js/main.js): what js/ticket.js and js/pane.js call or read.
foreach (['saveDraft', 'rememberNote', 'isNote', 'addQueryParam', 'fsFloatingAlertsInit', 'showFloatingAlert', 'initReplyForm', 'initConversation'] as $name) {
    $parts[$name.'()'] = ['script', 'function '.$name.'(', 'saving, messages or the start of the page fails in the pane'];
}
foreach (['fs_reply_changed', 'fs_processing_save_draft', 'fs_processing_send_reply', 'fs_editor_change_timeout', 'upload_in_progress'] as $name) {
    $parts[$name] = ['script', 'var '.$name, 'the inbox no longer knows whether a draft is saved'];
}
$parts += [
    'x_embed in answers' => ['script', "indexOf('x_embed=1')", 'the page leaves the pane after an action'],
    'action=send_reply' => ['script', 'action=send_reply', '"send and next" no longer follows the list'],
    'action=save_draft' => ['script', 'action=save_draft', 'every saved draft redraws the list'],
    'View As messages' => ['read', 'thread-message', 'View As shows no messages in the pane'],
    'View As without an answer' => ['read', '!conv-reply', 'View As offers a way to write'],
];

/** The names of the parts that are missing in what was read. */
function missing(array $parts, array $read)
{
    return array_keys(array_filter($parts, static function ($part) use ($read) {
        list($where, $mark) = $part;
        if ($mark[0] === '!') {
            return $read[$where] === '' || strpos($read[$where], substr($mark, 1)) !== false;
        }
        return isset($part[3]) ? !preg_match($part[3], $read[$where]) : strpos($read[$where], $mark) === false;
    }));
}

$visit = static function ($address) use ($app, $kernel) {
    $request = \Illuminate\Http\Request::create($address);
    $app->instance('request', $request);
    return $kernel->handle($request);
};
foreach (['reply_form.after', 'conversation.after_threads'] as $hook) {
    \Eventy::addAction($hook, static function () use ($hook) { echo '<!--check-'.$hook.'-->'; }, 99, 1);
}
\Eventy::addAction('javascript', static function () { echo '/*check-javascript*/'; }, 99);
\Eventy::addAction('masterinbox.place', static function ($name) { echo '<!--check-'.$name.'-->'; }, 99, 1);

\DB::beginTransaction();
try {
    foreach (['masterinbox_preview' => '1'] as $name => $value) {
        \App\Option::$cache[$name] = $value;
    }
    $admin = \App\User::where('role', \App\User::ROLE_ADMIN)->where('type', \App\User::TYPE_USER)->where('status', \App\User::STATUS_ACTIVE)->firstOrFail();
    \Auth::setUser($admin);
    $ticket = \App\Conversation::where('state', \App\Conversation::STATE_PUBLISHED)->where('type', \App\Conversation::TYPE_EMAIL)->whereNotNull('customer_email')
        ->whereNotNull('customer_id')->whereHas('threads', static function ($threads) { $threads->where('type', \App\Thread::TYPE_CUSTOMER); })->orderBy('id', 'desc')->firstOrFail();
    $marks = '?'.http_build_query(\Modules\MasterInbox\Preview\Address::MARKS);
    $address = config('app.url').'/conversation/'.$ticket->id;
    $first = $visit($address.$marks);
    $page = $first->headers->has('Location') ? $visit($first->headers->get('Location')) : $first;
    $read = [
        'redirect' => (string)$first->headers->get('Location'), 'page' => (string)$page->getContent(), 'headers' => (string)$page->headers,
        'script' => (string)file_get_contents(public_path('js/main.js')),
        'read' => (string)$visit(route('master_inbox.preview', ['id' => $ticket->id, 'view_as' => $admin->id]).'&'.substr($marks, 1))->getContent(),
    ];
    if (in_array('--prove', $argv, true)) {
        // The page as it would be if FreeScout knew no embedded mode, and then every other part taken away by its own words.
        $plain = (string)$visit($address.'?folder_id='.$ticket->getCurrentFolder($ticket->folder_id))->getContent();
        $silent = in_array('x_embed', missing($parts, ['page' => $plain] + $read), true) ? [] : ['x_embed'];
        foreach ($parts as $name => $part) {
            if ($part[1][0] !== '!') {
                $without = [$part[0] => str_replace($part[1], '', $read[$part[0]])] + $read;
                $silent = array_merge($silent, in_array($name, missing($parts, $without), true) ? [] : [$name]);
            }
        }
        echo $silent ? 'NOT NOTICED: '.implode(', ', $silent).PHP_EOL : count($parts)." parts: each one is named when it is missing.\n";
        $lost = $silent;
    } else {
        $lost = missing($parts, $read);
        foreach ($lost as $name) {
            echo 'MISSING  '.$name.': '.$parts[$name][2].PHP_EOL;
        }
        echo 'FreeScout '.config('app.version').': '.(count($parts) - count($lost)).' of '.count($parts)." parts the pane leans on are there.\n";
    }
} finally {
    \DB::rollBack();
}
exit($lost ? 1 : 0);
