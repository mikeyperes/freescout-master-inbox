<?php

// Answers one page request of a real help desk from the command line, as one staff member, so the inbox can be used in a browser
// before anyone else sees a change: php Tests/preview.php <help desk folder> < request.json
//
// Tests/browser.mjs calls it for each request its browser makes. It opens no port and adds no address: it reads one request, runs it
// through the help desk as a visit would, and prints the answer as JSON.
//   options  settings held in memory for this one answer; none is saved
//   staff    the ID of the staff member who looks
//   store    a folder for the visitor's session, used in place of the help desk's own
//   tickets  the IDs of the test tickets whose notes, drafts, status and assignment a request may really change
//
// Nothing leaves it: it runs only where the process has no network at all (unshare -n), with mail, queue and live alerts off.
// Nobody is told about a change either: no module hears of it, and FreeScout's own list of people to notify is emptied before it is read.
// A reply or a forward is rehearsed: FreeScout makes it, up to the job that would hand it to the mail server. That job is caught, everything is
// taken back, and the header X-Rehearsal says what would have been sent. Every other change, to any other ticket or of any other kind, is
// made inside a database transaction that is taken back.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

/** Prints one answer the way the browser script reads it. */
function answer($status, array $headers, $body)
{
    echo json_encode(['status' => $status, 'headers' => $headers, 'body' => base64_encode($body)], JSON_THROW_ON_ERROR);
}

if (preg_match_all('/^\s*(\w+):/m', (string)file_get_contents('/proc/net/dev'), $cards) && array_diff($cards[1], ['lo'])) {
    fwrite(STDERR, "Run this without a network: unshare -n php Tests/preview.php <help desk folder>\n");
    exit(2);
}

$desk = rtrim($argv[1] ?? '', '/');
$ask = json_decode((string)stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR)
    + ['method' => 'GET', 'cookies' => [], 'body' => '', 'headers' => [], 'options' => [], 'staff' => 0, 'store' => null, 'tickets' => []];
parse_str($ask['body'], $body);

if (!function_exists('e')) {
    /** The help desk's own version of this helper (public/index.php): unlike the framework's, it takes a missing value as an empty one. */
    function e($value, $doubleEncode = false)
    {
        return $value instanceof \Illuminate\Contracts\Support\Htmlable ? $value->toHtml() : htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8', $doubleEncode);
    }
}

/** The message FreeScout made and the jobs it would have started, read before everything is taken back. */
function rehearsed(array $body)
{
    $jobs = new \ReflectionProperty(\Illuminate\Support\Testing\Fakes\QueueFake::class, 'jobs');
    $jobs->setAccessible(true);
    $ticket = \App\Conversation::find($body['conversation_id'] ?? 0);
    $thread = \App\Thread::where('created_by_user_id', auth()->id())->where('state', \App\Thread::STATE_PUBLISHED)->orderBy('id', 'desc')->first();
    return ['jobs' => array_keys($jobs->getValue(\Illuminate\Support\Facades\Queue::getFacadeRoot())), 'ticket_status' => $ticket->status, 'ticket_user' => $ticket->user_id]
        + $thread->only(['conversation_id', 'type', 'body', 'from', 'status', 'user_id', 'has_attachments'])
        + ['to' => $thread->getToArray(), 'cc' => $thread->getCcArray(), 'bcc' => $thread->getBccArray(), 'files' => $thread->all_attachments()->pluck('file_name')->all()];
}

$path = (string)parse_url($ask['url'], PHP_URL_PATH);
$operation = $body['operation'] ?? '';
$writes = !in_array($ask['method'], ['GET', 'HEAD'], true);
$tests = array_map('strval', $ask['tickets']);
$reads = !$writes && preg_match('#/master-inbox(/|$)#', $path);

/** The files of a form that a browser sent in parts, put where PHP itself would have put them, and its fields. */
function parts($raw, $type, array &$fields)
{
    $files = [];
    preg_match('/boundary=(.+)$/', $type, $found);
    foreach (array_slice(explode('--'.$found[1], $raw), 1, -1) as $part) {
        list($head, $content) = explode("\r\n\r\n", $part, 2);
        $content = substr($content, 0, -2);
        preg_match('/ name="([^"]*)"/', $head, $name);
        if (!preg_match('/filename="([^"]*)"/', $head, $file)) {
            $fields[$name[1]] = $content;
            continue;
        }
        $place = tempnam(sys_get_temp_dir(), 'mi-preview-');
        file_put_contents($place, $content);
        register_shutdown_function(static function () use ($place) { @unlink($place); });
        $files[$name[1]] = new \Illuminate\Http\UploadedFile($place, $file[1], null, null, null, true);
    }
    return $files;
}

require $desk.'/vendor/autoload.php';
$_COOKIE = $ask['cookies'];
$host = parse_url($ask['url'], PHP_URL_HOST);
$_SERVER = ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_USER_AGENT' => 'Mozilla/5.0 (inbox preview) Chrome/140', 'HTTP_HOST' => $host, 'HTTPS' => 'on'] + $_SERVER;
foreach ($ask['headers'] as $name => $value) {
    $_SERVER['HTTP_'.strtoupper(str_replace('-', '_', $name))] = $value;
}
$app = require $desk.'/bootstrap/app.php';
\App\Option::$cache = $ask['options'];
$kernel = $app->make(\Illuminate\Contracts\Http\Kernel::class);
$files = !empty($ask['parts']) ? parts(base64_decode($ask['parts']), $ask['headers']['content-type'] ?? '', $body) : [];
$request = \Illuminate\Http\Request::create($ask['url'], $ask['method'], $body, $ask['cookies'], $files, $_SERVER);
$app->instance('request', $request);
$kernel->bootstrap();
config([
    'mail.driver' => 'array', 'queue.connections.preview' => ['driver' => 'null'], 'queue.default' => 'preview',
    'broadcasting.connections.preview' => ['driver' => 'null'], 'broadcasting.default' => 'preview',
    'session.driver' => 'file', 'session.files' => $ask['store'],
]);
\Auth::setUser(\App\User::where('type', \App\User::TYPE_USER)->where('status', \App\User::STATUS_ACTIVE)->findOrFail($ask['staff']));

/** Whether a change is one this preview may really make: on a test ticket, or what a person keeps for their own screen. */
$real = (static function () use ($path, $operation, $body, $tests) {
    if (preg_match('#/master-inbox/(density|shortcuts|views|views/\d+/remove)$#', $path)) {
        return true;
    }
    if (preg_match('#/master-inbox/(preview|shortcuts|snooze|hide-needs-attention)/(\d+)$#', $path, $found)) {
        return in_array($found[2], $tests, true) && ($body['status'] ?? '') !== '4';
    }
    if (preg_match('#/conversation/upload$#', $path)) {
        // A file belongs to no ticket until an answer is saved. The caller removes what the check uploaded.
        return (bool)$tests;
    }
    if (preg_match('#/conversation/ajax$#', $path)) {
        $ticket = $body['conversation_id'] ?? \DB::table('threads')->where('id', $body['thread_id'] ?? 0)->value('conversation_id');
        $action = $body['action'] ?? '';
        return in_array((string)$ticket, $tests, true) && (in_array($action, ['save_draft', 'discard_draft', 'conversation_change_status', 'conversation_change_user'], true)
            || ($action === 'send_reply' && !empty($body['is_note']) && empty($body['subtype'])));
    }
    return (bool)preg_match('#/master-inbox/bulk$#', $path) && in_array($operation, ['assign', 'close', 'reopen'], true)
        && !array_diff(array_map('strval', $body['ids'] ?? []), $tests);
})();
$rehearsal = $writes && ($body['action'] ?? '') === 'send_reply' && !$real;
if ($rehearsal) {
    \Illuminate\Support\Facades\Queue::fake();
}
if ($writes) {
    // Summary: keeps a test change from every module that tells people about changes.
    // Issue: with mail, queue, live alerts and the network off, a module's own list of notices still got a line about a test note.
    // Solution: during a change no module is told at all. The help desk's own counters do not go through these hooks.
    \Eventy::removeAllActions();
}
if (!$real && !$reads) {
    \DB::beginTransaction();
}
try {
    $response = $kernel->handle($request);
    if ($rehearsal) {
        $response->headers->set('X-Rehearsal', base64_encode(json_encode(rehearsed($body))));
    }
    // FreeScout notifies people from this list when the answer is out. It is empty here, so there is nobody to notify.
    \App\Subscription::$occurred_events = [];
    $kernel->terminate($request, $response);
} finally {
    while (!$real && !$reads && \DB::transactionLevel() > 0) {
        \DB::rollBack();
    }
}
$headers = ['Content-Type' => 'text/html; charset=UTF-8'];
foreach ($response->headers->allPreserveCase() as $name => $values) {
    $headers[$name] = implode("\n", $values);
}
answer($response->getStatusCode(), $headers, (string)$response->getContent());
