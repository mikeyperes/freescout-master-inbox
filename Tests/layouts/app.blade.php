{{-- Minimal shell isolates the real inbox views from other modules and live counters. --}}
@yield('stylesheets')
@php \Eventy::action('menu.append') @endphp
@yield('sidebar')
@yield('content')
@yield('body_bottom')
@yield('javascripts')
