{{-- The folder column: whose inbox it is, then the folders, the saved views and the mailboxes. --}}
@php use Modules\MasterInbox\Screen\Icons; $viewer = $context['effective_user']; @endphp
<div class="mi-side" id="mi-side">
    <div class="mi-bar mi-side-bar">
        <button type="button" class="mi-ib" data-mi-side aria-controls="mi-side" title="{{ __('Hide folders') }}" aria-label="{{ __('Hide folders') }}">{!! Icons::svg('panel-left-close') !!}</button>
        @if (auth()->user()->isAdmin())
            <button type="button" class="mi-me" popovertarget="mi-as" title="{{ __('View As') }}">
        @else
            <div class="mi-me">
        @endif
            <span class="mi-face mi-face-m {{ \Modules\MasterInbox\Refresh\Presenter::tone($viewer->id) }}" aria-hidden="true">{{ \Modules\MasterInbox\Screen\Card::initials($viewer->getFullName()) }}</span>
            <span class="mi-me-name"><strong>{{ $viewer->getFullName() }}</strong><small>{{ $readonly ? __('View As, read only') : __('My inbox') }}</small></span>
        @if (auth()->user()->isAdmin())
            {!! Icons::svg('chevron-down', 'mi-i-s') !!}
            </button>
            <div class="mi-menu mi-menu-scroll" id="mi-as" popover aria-label="{{ __('View As') }}">
                <p class="mi-menu-title">{{ __('View As') }}</p>
                @foreach (collect([null])->concat($staff) as $person)
                    @php $id = $person ? $person->id : 0; $address = array_diff_key($params, ['view_as' => 1, 'mailbox' => 1, 'filters' => 1] + (isset($extensions['folders'][$status]['personal_id']) ? ['status' => 1] : [])); @endphp
                    <a href="{{ route('master_inbox.index', $address + ['view_as' => $id]) }}" class="{{ $context['view_as_id'] == $id ? 'mi-on' : '' }}" {!! $context['view_as_id'] == $id ? 'aria-current="true"' : '' !!}>{{ $person ? $person->getFullName() : __('My inbox') }}</a>
                @endforeach
            </div>
        @else
            </div>
        @endif
    </div>
    <nav class="mi-folders" aria-label="{{ __('Folders') }}" data-mi-part="menu">
        @if (isset($snapshot)){!! $snapshot['parts']['menu'] !!}@else @include('masterinbox::screen.menu')@endif
    </nav>
</div>
<button type="button" class="mi-shade" data-mi-side tabindex="-1" aria-label="{{ __('Hide folders') }}"></button>
