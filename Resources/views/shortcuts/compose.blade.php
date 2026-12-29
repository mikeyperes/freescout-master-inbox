{{-- Opens the ticket's own reply or forward box when the inbox asked for it after the # of the address. It never submits it. --}}
jQuery(function ($) {
    var button = {'#mi-reply': '.conv-reply', '#mi-forward': '.conv-forward'}[location.hash];
    if (!button) return;
    history.replaceState(null, '', location.pathname + location.search);
    if ($('.conv-reply-block').hasClass('hidden')) $(button + ':first').trigger('click');
});
