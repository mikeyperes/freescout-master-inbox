{{-- The stock FreeScout modal is outside the search form so no forms are nested. --}}
@php $personal = $extensions['folders'][$status]['personal_id'] ?? null; @endphp
@if ($personal || !isset($extensions['folders'][$status]))
    <div class="modal fade" id="mi-view-dialog" tabindex="-1" role="dialog" aria-labelledby="mi-view-title">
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
                        <p class="help-block">{{ __('Save the current folder, mailbox, search and filters for your account.') }}</p>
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
@if (!empty($extensions['folders'][$status]['unavailable']))
    <p class="alert alert-info">{{ __('This view contains a mailbox or filter that is no longer available.') }}</p>
@endif
