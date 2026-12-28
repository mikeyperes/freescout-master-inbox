{{-- Saved folders are private and cannot be nested or created in View As. --}}
@if (isset($extensions['folders'][$status]['personal_id']))
    <button type="button" class="btn btn-default" data-toggle="modal" data-target="#mi-view-dialog"><i class="glyphicon glyphicon-bookmark" aria-hidden="true"></i> {{ __('Remove view') }}</button>
@elseif (!isset($extensions['folders'][$status]))
    <button type="button" class="btn btn-default" data-toggle="modal" data-target="#mi-view-dialog"><i class="glyphicon glyphicon-bookmark" aria-hidden="true"></i> {{ __('Save view') }}</button>
@endif
