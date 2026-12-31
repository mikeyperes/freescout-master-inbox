{{-- Confirm Core resolved the expected ticket without its production scripts. In the pane it runs the hooks of Core's own page, in their order. --}}
ticket {{ $conversation->id }}
@if (request('x_inbox'))
<body class="@action('body.class')">
@action('layout.head')
@foreach (\App\Misc\ConversationActionButtons::getActionsByLocation(\App\Misc\ConversationActionButtons::getActions($conversation, auth()->user(), $mailbox), 'toolbar') as $key => $action)[{{ $key }}]@endforeach
@action('conversation.action_buttons', $conversation, $mailbox)
@action('conversation.append_action_buttons', $conversation, $mailbox)
@action('conversation.convinfo.prepend', $conversation, $mailbox)
@action('conversation.after_subject_block', $conversation, $mailbox)
@action('conv_editor.editor_toolbar_prepend', $mailbox, $conversation)
@action('layout.body_bottom')
@endif
