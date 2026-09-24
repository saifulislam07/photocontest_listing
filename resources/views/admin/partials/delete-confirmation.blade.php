@section('plugins.Sweetalert2', true)

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const confirmSubmit = function (form, options) {
                // SweetAlert loads from a CDN. If it is blocked or down, fall
                // back to the browser's own dialog rather than deleting
                // without asking.
                if (typeof Swal === 'undefined') {
                    if (window.confirm(options.title + '\n\n' + options.text)) {
                        form.submit();
                    }
                    return;
                }

                Swal.fire({
                    title: options.title,
                    text: options.text,
                    type: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    confirmButtonText: options.confirmButtonText || 'Delete',
                    cancelButtonText: 'Cancel',
                }).then(function (result) {
                    if (result.value) {
                        form.submit();
                    }
                });
            };

            document.querySelectorAll('[data-delete-form]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    confirmSubmit(form, {
                        title: form.dataset.confirmTitle || 'Delete this item?',
                        text: form.dataset.confirmText || 'This action cannot be undone.',
                    });
                });
            });

            document.querySelectorAll('[data-bulk-delete-form]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();

                    const selected = Array.from(form.elements).filter(function (element) {
                        return element.name === 'ids[]' && element.checked;
                    }).length;

                    if (! selected) {
                        if (typeof window.adminToast === 'function') {
                            window.adminToast('info', 'Tick the rows you want to delete first.', 'Nothing selected');
                        } else {
                            alert('Please select at least one item.');
                        }
                        return;
                    }

                    confirmSubmit(form, {
                        title: form.dataset.confirmTitle || 'Delete selected items?',
                        text: selected + ' selected item(s) will be deleted.' + (form.dataset.confirmText ? ' ' + form.dataset.confirmText : ''),
                        confirmButtonText: 'Delete selected',
                    });
                });
            });

            document.querySelectorAll('[data-check-all]').forEach(function (checkbox) {
                checkbox.addEventListener('change', function () {
                    const target = checkbox.dataset.checkAll;

                    document.querySelectorAll('[data-check-group="' + target + '"]').forEach(function (item) {
                        item.checked = checkbox.checked;
                    });
                });
            });
        });
    </script>
@endpush
