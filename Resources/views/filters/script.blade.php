{{-- Keep both date inputs in range while the server independently checks the dates. --}}
(function ($) {
    var first = $('#mi-filter-from'), last = $('#mi-filter-through');

    // Each calendar can include the other boundary.
    function constrainDates() {
        first.attr('max', last.val() || null);
        last.attr('min', first.val() || null);
    }
    first.add(last).on('change', constrainDates);
    constrainDates();
})(jQuery);
