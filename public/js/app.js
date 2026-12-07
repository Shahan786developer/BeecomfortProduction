(function () {
    'use strict';

    const HB = window.HB || {};
    window.HB = HB;

    HB.initTomSelect = function (element, options) {
        if (!element || element.tomselect) {
            return element ? element.tomselect : null;
        }

        if (typeof TomSelect === 'undefined') {
            return null;
        }

        return new TomSelect(element, Object.assign({
            create: false,
            allowEmptyOption: true,
            sortField: { field: 'text', direction: 'asc' },
            maxOptions: 500,
            placeholder: element.dataset.placeholder || 'Select…',
        }, options || {}));
    };

    HB.formatMoney = function (value) {
        const number = Number(value) || 0;

        return 'Rs ' + number.toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    };

    HB.formatQty = function (value) {
        return (Number(value) || 0).toLocaleString('en-US');
    };

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('select.tom-select').forEach(function (element) {
            HB.initTomSelect(element);
        });

        const sidebarToggle = document.getElementById('sidebarToggle');
        const sidebarBackdrop = document.getElementById('sidebarBackdrop');

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function () {
                document.body.classList.toggle('sidebar-open');
            });
        }

        if (sidebarBackdrop) {
            sidebarBackdrop.addEventListener('click', function () {
                document.body.classList.remove('sidebar-open');
            });
        }

        document.querySelectorAll('form[data-confirm]').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm(form.dataset.confirm || 'Are you sure?')) {
                    event.preventDefault();
                }
            });
        });

        document.querySelectorAll('.app-alert').forEach(function (alert) {
            window.setTimeout(function () {
                if (window.bootstrap && bootstrap.Alert) {
                    bootstrap.Alert.getOrCreateInstance(alert).close();
                }
            }, 7000);
        });

        document.querySelectorAll('[data-print]').forEach(function (button) {
            button.addEventListener('click', function () {
                window.print();
            });
        });

        function updateTableHints() {
            document.querySelectorAll('.table-responsive').forEach(function (wrapper) {
                const scrollable = wrapper.scrollWidth > wrapper.clientWidth + 1;
                const previous = wrapper.previousElementSibling;
                const hasHint = previous && previous.classList.contains('table-scroll-hint');

                if (scrollable && !hasHint) {
                    const hint = document.createElement('div');
                    hint.className = 'table-scroll-hint';
                    hint.setAttribute('aria-hidden', 'true');
                    hint.innerHTML = '<i class="bi bi-arrows-move"></i> Swipe sideways to see all columns';
                    wrapper.parentNode.insertBefore(hint, wrapper);
                } else if (!scrollable && hasHint) {
                    previous.remove();
                }
            });
        }

        updateTableHints();
        window.addEventListener('load', updateTableHints);

        let tableHintTimer;
        window.addEventListener('resize', function () {
            clearTimeout(tableHintTimer);
            tableHintTimer = setTimeout(updateTableHints, 150);
        });
    });
})();
