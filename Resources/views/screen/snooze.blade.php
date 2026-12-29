{{-- When a ticket comes back. The script writes the dates of the quick choices; the field takes any other time in the person's own time zone. --}}
<div class="mi-menu" id="mi-pick-snooze" popover aria-label="{{ __('Snooze until') }}">
    <p class="mi-menu-title">{{ __('Snooze until') }}</p>
    <button type="button" data-mi-give="snooze" data-mi-day="1">{{ __('Tomorrow morning') }}<small></small></button>
    <button type="button" data-mi-give="snooze" data-mi-day="monday">{{ __('Next Monday morning') }}<small></small></button>
    <button type="button" data-mi-give="snooze" data-mi-day="7">{{ __('In a week') }}<small></small></button>
    <form class="mi-when">
        <label for="mi-until">{{ __('Another time') }}</label>
        <input type="datetime-local" class="form-control" id="mi-until" name="until" required>
        <button class="btn btn-primary btn-sm">{{ __('Apply') }}</button>
    </form>
</div>
