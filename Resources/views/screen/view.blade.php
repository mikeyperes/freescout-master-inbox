{{-- Saving or removing a personal folder. Stands at the end of the page, outside the search form and the list. --}}
@php
    $personal = $extensions['folders'][$status]['personal_id'] ?? null;
    $within = $context['mailboxes']->firstWhere('id', $params['mailbox'] ?? 0);
@endphp
@if ($personal || !isset($extensions['folders'][$status]))
    <div class="modal fade mi-dialog" id="mi-view-dialog" tabindex="-1" role="dialog" aria-labelledby="mi-view-title">
        <div class="modal-dialog" role="document">
            <form class="modal-content" method="post" action="{{ $personal ? route('master_inbox.views.remove', ['id' => $personal]) : route('master_inbox.views.create') }}">
                {{ csrf_field() }}
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('Close') }}">&times;</button>
                    <h4 class="modal-title" id="mi-view-title">{{ $personal ? __('Remove view') : __('Save view') }}</h4>
                </div>
                <div class="modal-body">
                    @if ($personal)
                        <p>{{ __('Remove “:name” from your folders? The tickets will stay in the inbox.', ['name' => $folder]) }}</p>
                    @else
                        <label for="mi-view-name">{{ __('View name') }}</label>
                        <input type="text" class="form-control" name="name" id="mi-view-name" maxlength="80" required>
                        <p class="mi-kept-title">{{ __('This view will keep') }}</p>
                        {{-- The script adds what the search form holds at the moment the dialog opens. --}}
                        <ul class="mi-kept" data-mi-kept>
                            <li><span>{{ __('Folder') }}</span> <b>{{ $folder }}</b></li>
                            <li><span>{{ __('Mailbox') }}</span> <b>{{ $within ? $within->name : __('All Mailboxes') }}</b></li>
                        </ul>
                        <p class="mi-soft">{{ __('It becomes a folder in your own side menu. Nobody else sees it.') }}</p>
                    @endif
                    <p role="alert" class="alert alert-danger hidden">{{ __('Could not save this change. Check the filters, use a unique name and make sure you have room for another view.') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('Cancel') }}</button>
                    <button type="submit" class="btn btn-primary">{{ $personal ? __('Remove view') : __('Save view') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif
