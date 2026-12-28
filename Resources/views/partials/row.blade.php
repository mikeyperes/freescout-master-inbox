{{-- One ticket. Every cell has its own class, so a theme never has to count columns. --}}
@php
    $states = [
        \App\Conversation::STATUS_ACTIVE => 'active', \App\Conversation::STATUS_PENDING => 'pending',
        \App\Conversation::STATUS_CLOSED => 'closed', \App\Conversation::STATUS_SPAM => 'spam',
    ];
    $state = $states[$ticket->status] ?? 'pending';
    // Bold and tinted means: open, and the customer wrote last.
    $waiting = $ticket->mi_waiting_on_team && in_array($state, ['active', 'pending'], true);
    $preview = \Modules\MasterInbox\Services\Features::enabled('preview');
    $snooze = !$readonly && \Modules\MasterInbox\Services\Features::enabled('snooze');
    $actions = $readonly ? [] : \Eventy::filter('masterinbox.row_actions', [], $ticket, $context);
    $name = '#'.$ticket->number.' '.$ticket->getSubject();
@endphp
<tr data-ticket="{{ $ticket->id }}" data-number="{{ $ticket->number }}" class="{{ $waiting ? 'mi-row-waiting' : '' }} {{ $ticket->mi_needs_attention ? 'mi-row-attention' : '' }}">
    @if ($bulk)
        <td class="mi-cell-select"><input type="checkbox" form="mi-bulk" name="ids[]" value="{{ $ticket->id }}" aria-label="{{ __('Select ticket :number', ['number' => $ticket->number]) }}"></td>
    @endif
    <td class="mi-cell-mailbox">
        @if ($ticket->mailbox)
            <div class="mi-clip" title="{{ $ticket->mailbox->name }}"><span class="mi-dot {{ $tone($ticket->mailbox_id) }}"></span>{{ $ticket->mailbox->name }}</div>
        @endif
    </td>
    <td class="mi-cell-customer">
        <div class="mi-clip mi-who"><span class="mi-name">{{ $ticket->customer ? $ticket->customer->getFullName(true) : $ticket->customer_email }}</span>
            @if ($ticket->threads_count > 1)
                <span class="mi-count" title="{{ __('Messages in this ticket') }}">{{ $ticket->threads_count }}</span>
            @endif
        </div>
        <div class="mi-clip mi-soft mi-email" title="{{ $ticket->customer_email }}">{{ $ticket->customer_email }}</div>
    </td>
    <td class="mi-cell-conversation"><div class="mi-conversation">
        <div class="mi-line mi-subject" title="{{ $name }}">
            @if ($ticket->has_attachments)
                <span class="glyphicon glyphicon-paperclip" role="img" aria-label="{{ __('Attachments') }}"></span>
            @endif
            @if ($readonly)
                {{ $name }}
            @else
                <a class="mi-ticket" href="{{ \App\Conversation::conversationUrl($ticket->id, $ticket->folder_id) }}">{{ $name }}</a>
            @endif
        </div>
        <div class="mi-line mi-soft">{{ $ticket->preview }}</div>
        @if (!empty($viewers[$ticket->id]))
            <div class="mi-line mi-soft">{{ implode(', ', $viewers[$ticket->id]) }}</div>
        @endif
        @if ($ticket->mi_needs_attention || $actions || $snooze || $preview || ($keys && !$readonly))
            <div class="mi-extra">
                @if ($ticket->mi_needs_attention)
                    <span class="mi-pill mi-state-attention mi-attention-badge">{{ __('Needs Attention') }}</span>
                    @unless ($readonly)
                        <button type="button" class="btn btn-default btn-xs mi-hide-flag-btn" data-url="{{ route('master_inbox.hide_needs_attention', ['conversation_id' => $ticket->id]) }}">{{ __('Hide Flag') }}</button>
                    @endunless
                @endif
                @if ($keys && !$readonly)
                    @include('masterinbox::shortcuts.buttons')
                @endif
                @if ($preview)
                    <button type="button" class="btn btn-default btn-xs" data-mi-preview="{{ route('master_inbox.preview', ['id' => $ticket->id, 'view_as' => $context['view_as_id']]) }}">{{ __('Preview') }}</button>
                @endif
                @if ($snooze)
                    @include('masterinbox::snooze.control')
                @endif
                @foreach ($actions as $action)
                    <form method="post" action="{{ $action['url'] }}">
                        {{ csrf_field() }}
                        <button class="btn btn-default btn-xs">{{ $action['label'] }}</button>
                    </form>
                @endforeach
            </div>
        @endif
    </div></td>
    <td class="mi-cell-assigned"><div class="mi-clip {{ $ticket->user ? '' : 'mi-soft' }}">{{ $ticket->user_id && $ticket->user ? $ticket->user->getFullName() : __('Unassigned') }}</div></td>
    <td class="mi-cell-status">
        <span class="mi-pill mi-state-{{ $state }}">{{ ucfirst($ticket->getStatusName()) }}</span>
        @if ($ticket->mi_last_replied_by_team)
            <span class="mi-wait mi-state-responded">{{ __('Responded') }}</span>
        @elseif ($ticket->mi_waiting_on_team)
            <span class="mi-wait mi-state-waiting">{{ __('Awaiting Reply') }}</span>
        @endif
    </td>
    <td class="mi-cell-activity">{{ $ticket->mi_last_activity_at ? \App\User::dateDiffForHumans($ticket->mi_last_activity_at) : '' }}</td>
    @foreach ($extensions['columns'] as $key => $column)
        @php $value = \Modules\MasterInbox\Extensions\ColumnValue::normalize($column['value']($ticket, $context)); @endphp
        <td class="mi-cell-more mi-cell-{{ $key }}" data-label="{{ $column['label'] }}">@if (is_array($value) && $value)@include('masterinbox::partials.column', ['badges' => $value])@else{{ is_array($value) ? '' : $value }}@endif</td>
    @endforeach
</tr>
