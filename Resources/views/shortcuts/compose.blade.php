{{-- Opening a composer never submits it. --}}
jQuery(function ($) {
    if ($('.conv-reply-block').hasClass('hidden')) $('.conv-reply:first').trigger('click');
});
