{{-- What the inbox knows about the ticket, beside FreeScout's own status, assignee and watchers. --}}
@if ($conversation->mailbox)
    <li class="mi-in-box"><span class="mi-chip mi-box" title="{{ __('Mailbox') }}: {{ $conversation->mailbox->name }}"><span class="mi-dot {{ \Modules\MasterInbox\Refresh\Presenter::tone($conversation->mailbox_id) }}"></span>{{ $conversation->mailbox->name }}</span></li>
@endif
@if ($readonly)
    <li><span class="mi-chip mi-state-{{ \Modules\MasterInbox\Refresh\Presenter::state($conversation) }}">{{ ucfirst($conversation->getStatusName()) }}</span></li>
    <li><span class="mi-chip">{{ $conversation->user_id && $conversation->user ? $conversation->user->getFullName() : __('Unassigned') }}</span></li>
@endif
@if ($asleep)
    <li><span class="mi-chip">{!! \Modules\MasterInbox\Screen\Icons::svg('clock', 'mi-i-s') !!}{{ __('Until :date', ['date' => \App\User::dateFormat($asleep)]) }}</span></li>
@endif
@if ($details)
    <li class="mi-in-details">@include('masterinbox::screen.chips', ['whole' => true])</li>
@endif
