{{--
    Flash messages as toasts, on every admin page (included from
    vendor/adminlte/page.blade.php).

    Controllers flash `status` (success) or `error`; `success`, `warning` and
    `info` work too. A failed form submit adds one toast pointing at the
    fields. The toasts are rendered here in HTML so the message shows even if
    the script below never runs; the script only adds the timer and close
    button, and window.adminToast(type, message) for other scripts.
--}}
@php
    $toastTypes = [
        'success' => ['title' => 'Done', 'icon' => 'fa-check'],
        'error' => ['title' => 'Could not complete that', 'icon' => 'fa-exclamation'],
        'warning' => ['title' => 'Heads up', 'icon' => 'fa-exclamation-triangle'],
        'info' => ['title' => 'Note', 'icon' => 'fa-info'],
    ];

    // [type, title, message]
    $toasts = collect([
        'success' => session('status') ?? session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])
        ->filter(fn ($message) => is_string($message) && $message !== '')
        ->map(fn ($message, $type) => [$type, $toastTypes[$type]['title'], $message])
        ->values()
        ->all();

    if ($errors->any()) {
        $count = $errors->count();
        $toasts[] = ['error', 'Please check the form', $count === 1
            ? $errors->first()
            : "{$count} fields need attention. They are marked in red below."];
    }
@endphp

<div class="admin-toasts" id="admin-toasts" aria-live="polite">
    @foreach ($toasts as [$type, $title, $message])
        <div class="admin-toast admin-toast--{{ $type }}" role="{{ $type === 'error' ? 'alert' : 'status' }}" data-toast>
            <span class="admin-toast__icon" aria-hidden="true"><i class="fas {{ $toastTypes[$type]['icon'] }}"></i></span>
            <div class="admin-toast__body">
                <p class="admin-toast__title">{{ $title }}</p>
                <p class="admin-toast__message">{{ $message }}</p>
            </div>
            <button type="button" class="admin-toast__close" aria-label="Dismiss" data-toast-close>&times;</button>
            <span class="admin-toast__progress" aria-hidden="true"></span>
        </div>
    @endforeach
</div>

<script>
    (function () {
        var TYPES = @json($toastTypes);
        var container = document.getElementById('admin-toasts');

        function dismiss(toast) {
            if (toast.classList.contains('is-leaving')) {
                return;
            }
            toast.classList.add('is-leaving');
            // transitionend may never fire (reduced motion, hidden tab).
            setTimeout(function () { toast.remove(); }, 300);
        }

        function arm(toast) {
            // Errors stay longer: they usually need reading.
            var seconds = toast.classList.contains('admin-toast--error') ? 8 : 5;
            toast.style.setProperty('--toast-duration', seconds + 's');
            toast.classList.add('is-armed');

            toast.querySelector('[data-toast-close]').addEventListener('click', function () {
                dismiss(toast);
            });

            // The progress bar is the timer: hovering pauses both.
            toast.querySelector('.admin-toast__progress').addEventListener('animationend', function () {
                dismiss(toast);
            });
        }

        window.adminToast = function (type, message, title) {
            var meta = TYPES[type] || TYPES.info;
            var toast = document.createElement('div');
            toast.className = 'admin-toast admin-toast--' + (TYPES[type] ? type : 'info');
            toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
            toast.innerHTML =
                '<span class="admin-toast__icon" aria-hidden="true"><i class="fas ' + meta.icon + '"></i></span>' +
                '<div class="admin-toast__body"><p class="admin-toast__title"></p><p class="admin-toast__message"></p></div>' +
                '<button type="button" class="admin-toast__close" aria-label="Dismiss" data-toast-close>&times;</button>' +
                '<span class="admin-toast__progress" aria-hidden="true"></span>';
            // textContent, never innerHTML, for anything passed in.
            toast.querySelector('.admin-toast__title').textContent = title || meta.title;
            toast.querySelector('.admin-toast__message').textContent = message;
            container.appendChild(toast);
            arm(toast);

            return toast;
        };

        container.querySelectorAll('[data-toast]').forEach(arm);
    })();
</script>
