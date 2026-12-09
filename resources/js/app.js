import $ from 'jquery';

window.$ = window.jQuery = $;

// Configure jQuery AJAX with Laravel CSRF token automatically
const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

if (csrfToken) {
    $.ajaxSetup({
        headers: {
            'X-CSRF-TOKEN': csrfToken,
            'X-Requested-With': 'XMLHttpRequest',
        },
    });
}
