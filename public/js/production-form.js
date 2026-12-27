(function () {
    'use strict';

    function boot() {
        const form = document.getElementById('productionForm');
        if (!form) {
            return;
        }

        const configElement = document.getElementById('production-config');
        let config = {};

        try {
            config = JSON.parse(configElement ? configElement.textContent : '{}');
        } catch (error) {
            config = {};
        }

        const rates = config.rates || {};
        const availability = config.availability || {};
        const employeeData = config.employeeData || {};
        const isComplete = !!config.isComplete;
        const isRuff = !!config.isRuff;
        const isPacking = !!config.isPacking;
        const isEdit = !!config.isEdit;
        const hasAvailability = isComplete || isRuff || isPacking;

        const STD_SIZES = ['32', '34', '36', '38', '40', '42'];
        const PLUS_SIZES = ['44', '46', '48', '50'];
        const ALL_SIZES = STD_SIZES.concat(PLUS_SIZES);

        const container = document.getElementById('itemsContainer');
        const template = document.getElementById('itemRowTemplate');
        const addButton = document.getElementById('addRowBtn');
        const clientErrors = document.getElementById('clientErrors');
        const employeeSelect = document.getElementById('employee_id');
        const rowCountBadge = document.getElementById('rowCountBadge');
        const saveButton = document.getElementById('saveEntryBtn');

        if (!container) {
            return;
        }

        // Parses a positive number from a size input (supports decimals for dozens).
        function num(value) {
            const number = parseFloat(value);

            return Number.isFinite(number) && number > 0 ? number : 0;
        }

        // Sizes 32-42 are entered in dozens (x12 pieces); sizes 44-50 are pieces.
        function piecesForSize(size, value) {
            const number = num(value);

            if (STD_SIZES.indexOf(size) !== -1) {
                return Math.round(number * 12);
            }

            return Math.round(number);
        }

        function formatDozens(value) {
            const rounded = Math.round((Number(value) || 0) * 10000) / 10000;

            return String(rounded);
        }

        function money(value) {
            return 'Rs ' + (Number(value) || 0).toLocaleString('en-US', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }

        function escapeHtml(value) {
            return String(value)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function initials(name) {
            const parts = String(name || '').trim().split(/\s+/).filter(Boolean);
            if (!parts.length) {
                return '—';
            }

            return ((parts[0][0] || '') + (parts.length > 1 ? parts[parts.length - 1][0] : '')).toUpperCase();
        }

        function rows() {
            return Array.from(container.querySelectorAll('[data-row]'));
        }

        function selectIn(row, selector) {
            return row ? row.querySelector(selector) : null;
        }

        function getRate(row) {
            const articleSelect = selectIn(row, '[data-article]');
            const articleId = articleSelect ? articleSelect.value : '';

            if (!articleId) {
                return null;
            }

            const itemId = row.dataset.itemId || '';
            const originalArticle = row.dataset.originalArticle || '';
            const storedStd = Number(row.dataset.rateStd) || 0;
            const storedPlus = Number(row.dataset.ratePlus) || 0;

            if (itemId && articleId === originalArticle && (storedStd > 0 || storedPlus > 0)) {
                return { std: storedStd, plus: storedPlus, stored: true };
            }

            if (rates[articleId]) {
                return {
                    std: Number(rates[articleId].std) || 0,
                    plus: Number(rates[articleId].plus) || 0,
                    stored: false,
                };
            }

            return null;
        }

        function renderRates(row) {
            const display = selectIn(row, '[data-rate-display]');
            if (!display) {
                return;
            }

            const rate = getRate(row);

            if (!rate) {
                const articleSelect = selectIn(row, '[data-article]');
                const hasArticle = articleSelect && articleSelect.value;
                const label = hasArticle ? 'No rate' : '—';

                display.innerHTML =
                    '<div class="rate-chip ' + (hasArticle ? 'missing' : '') + '"><span>32–42</span><strong>' + label + '</strong></div>' +
                    '<div class="rate-chip plus ' + (hasArticle ? 'missing' : '') + '"><span>44–50</span><strong>' + label + '</strong></div>';
                return;
            }

            display.innerHTML =
                '<div class="rate-chip"><span>32–42</span><strong>' + money(rate.std) + '</strong></div>' +
                '<div class="rate-chip plus"><span>44–50</span><strong>' + money(rate.plus) + '</strong></div>';
        }

        function getAvailability(row) {
            const articleSelect = selectIn(row, '[data-article]');
            const colorSelect = selectIn(row, '[data-color]');
            const articleId = articleSelect ? articleSelect.value : '';
            const colorId = colorSelect ? colorSelect.value : '';

            if (!articleId || !colorId) {
                return null;
            }

            return availability[articleId] && availability[articleId][colorId]
                ? availability[articleId][colorId]
                : null;
        }

        function availabilityConfig() {
            if (isComplete) {
                return {
                    key: 'sizes',
                    totalKey: 'total',
                    label: 'Ruff remaining',
                    editLabel: 'Ruff available for this entry',
                    hint: 'Ruff remaining quantities',
                    warning: 'Ruff remaining',
                    missing: 'No Ruff production found for this article and color.',
                    verb: 'complete',
                };
            }

            if (isPacking) {
                return {
                    key: 'packing_sizes',
                    totalKey: 'packing_total',
                    label: 'Available to pack (Complete − Damaged − Packed)',
                    editLabel: 'Available to pack for this entry',
                    hint: 'available to pack quantities',
                    warning: 'available to pack',
                    missing: 'No completed pieces found for this article and color.',
                    verb: 'pack',
                };
            }

            return {
                key: 'cutting_sizes',
                totalKey: 'cutting_total',
                label: 'Cutting remaining',
                editLabel: 'Cutting available for this entry',
                hint: 'Cutting remaining quantities',
                warning: 'Cutting available',
                missing: 'No Cutting production found for this article and color.',
                verb: 'cut',
            };
        }

        function renderAvailability(row) {
            if (!hasAvailability) {
                return;
            }

            const box = selectIn(row, '[data-availability]');
            if (!box) {
                return;
            }

            const cfg = availabilityConfig();
            const articleSelect = selectIn(row, '[data-article]');
            const colorSelect = selectIn(row, '[data-color]');

            if (!articleSelect || !articleSelect.value || !colorSelect || !colorSelect.value) {
                box.innerHTML = '<div class="text-muted fs-8"><i class="bi bi-info-circle"></i> Select article and color to see ' + cfg.hint + '.</div>';
                return;
            }

            const data = getAvailability(row);

            if (!data) {
                box.innerHTML = '<div class="availability-warning"><i class="bi bi-exclamation-triangle"></i> ' + cfg.missing + '</div>';
                return;
            }

            const sizes = data[cfg.key] || {};
            const sizeTotal = Number(data[cfg.totalKey]) || 0;
            const chips = ALL_SIZES.map(function (size) {
                const value = Number(sizes[size] || 0);
                const className = value <= 0 ? 'zero' : (value <= 5 ? 'low' : '');

                return '<span class="avail-chip ' + className + '"><b>' + size + '</b> · ' + value + '</span>';
            }).join('');

            const label = isEdit ? cfg.editLabel : cfg.label;

            box.innerHTML =
                '<div class="availability-panel">' +
                    '<div class="avail-head"><span><i class="bi bi-boxes"></i> ' + label + '</span><strong>' +
                        sizeTotal + ' pcs</strong></div>' +
                    '<div class="avail-sizes">' + chips + '</div>' +
                '</div>';
        }

        function calculateRow(row) {
            const rate = getRate(row);
            let stdPieces = 0;
            let plusQty = 0;

            STD_SIZES.forEach(function (size) {
                const input = selectIn(row, '[data-size="' + size + '"]');
                stdPieces += piecesForSize(size, input ? input.value : 0);
            });

            PLUS_SIZES.forEach(function (size) {
                const input = selectIn(row, '[data-size="' + size + '"]');
                plusQty += piecesForSize(size, input ? input.value : 0);
            });

            const stdDozens = stdPieces / 12;
            const totalQty = stdPieces + plusQty;
            const amount = rate ? (stdPieces * rate.std) + (plusQty * rate.plus) : 0;

            const stdOut = selectIn(row, '[data-std-qty]');
            const stdDozensOut = selectIn(row, '[data-std-dozens]');
            const plusOut = selectIn(row, '[data-plus-qty]');
            const totalOut = selectIn(row, '[data-total-qty]');
            const amountOut = selectIn(row, '[data-row-amount]');

            if (stdOut) stdOut.textContent = stdPieces;
            if (stdDozensOut) stdDozensOut.textContent = formatDozens(stdDozens);
            if (plusOut) plusOut.textContent = plusQty;
            if (totalOut) totalOut.textContent = totalQty;
            if (amountOut) amountOut.textContent = money(amount);

            const articleSelect = selectIn(row, '[data-article]');
            const colorSelect = selectIn(row, '[data-color]');
            const caption = selectIn(row, '[data-row-caption]');
            const articleText = articleSelect && articleSelect.value
                ? articleSelect.options[articleSelect.selectedIndex].text
                : '';
            const colorText = colorSelect && colorSelect.value
                ? colorSelect.options[colorSelect.selectedIndex].text
                : '';

            if (caption) {
                caption.textContent = articleText && colorText
                    ? articleText + ' · ' + colorText
                    : 'Select article and color';
            }

            if (hasAvailability) {
                const cfg = availabilityConfig();
                const hasSelection = articleSelect && articleSelect.value && colorSelect && colorSelect.value;
                const data = hasSelection ? getAvailability(row) : null;
                const availSizes = data ? data[cfg.key] : null;
                let over = false;

                ALL_SIZES.forEach(function (size) {
                    const input = selectIn(row, '[data-size="' + size + '"]');
                    if (!input) {
                        return;
                    }

                    const pieces = piecesForSize(size, input.value);
                    const max = availSizes ? Number(availSizes[size] || 0) : 0;
                    const isOver = hasSelection && pieces > max;

                    input.classList.toggle('is-invalid', isOver);
                    if (isOver) {
                        over = true;
                    }
                });

                const warning = selectIn(row, '[data-availability-warning]');
                if (warning) {
                    warning.classList.toggle('d-none', !over);
                    warning.innerHTML = over
                        ? '<i class="bi bi-exclamation-triangle"></i> Exceeds ' + cfg.warning
                        : '';
                }
            }

            return { std: stdPieces, plus: plusQty, total: totalQty, amount: amount };
        }

        function updateTotals() {
            let stdQty = 0;
            let plusQty = 0;
            let totalQty = 0;
            let totalAmount = 0;
            const list = rows();

            list.forEach(function (row) {
                const calculated = calculateRow(row);
                stdQty += calculated.std;
                plusQty += calculated.plus;
                totalQty += calculated.total;
                totalAmount += calculated.amount;
            });

            const stdOut = document.getElementById('totalStd');
            const plusOut = document.getElementById('totalPlus');
            const qtyOut = document.getElementById('totalQty');
            const amountOut = document.getElementById('totalAmount');
            const rowsOut = document.getElementById('totalRows');

            if (stdOut) stdOut.textContent = stdQty;
            if (plusOut) plusOut.textContent = plusQty;
            if (qtyOut) qtyOut.textContent = totalQty;
            if (amountOut) amountOut.textContent = money(totalAmount);
            if (rowsOut) rowsOut.textContent = list.length;
            if (rowCountBadge) rowCountBadge.textContent = list.length + (list.length === 1 ? ' row' : ' rows');
        }

        function updateAll() {
            rows().forEach(function (row) {
                renderRates(row);
                renderAvailability(row);
            });
            updateTotals();
        }

        function updateEmployee() {
            const id = employeeSelect ? employeeSelect.value : '';
            const data = id ? employeeData[id] : null;

            const name = document.getElementById('empName');
            const designation = document.getElementById('empDesignation');
            const avatar = document.getElementById('empAvatar');
            const placeholder = document.getElementById('employeePlaceholder');
            const grid = document.getElementById('employeeInfoGrid');
            const cnic = document.getElementById('empCnic');
            const phone = document.getElementById('empPhone');
            const age = document.getElementById('empAge');
            const designationText = document.getElementById('empDesignationText');
            const balance = document.getElementById('empBalance');

            if (!data) {
                if (name) name.textContent = 'Select an employee';
                if (designation) designation.textContent = 'Details will appear here';
                if (avatar) avatar.textContent = '—';
                if (placeholder) placeholder.classList.remove('d-none');
                if (grid) grid.classList.add('d-none');
                if (balance) {
                    balance.textContent = money(0);
                    balance.classList.remove('negative');
                }
                return;
            }

            if (name) name.textContent = data.name || 'Employee';
            if (designation) designation.textContent = data.designation || 'Worker';
            if (avatar) avatar.textContent = initials(data.name);
            if (placeholder) placeholder.classList.add('d-none');
            if (grid) grid.classList.remove('d-none');
            if (cnic) cnic.textContent = data.cnic || '—';
            if (phone) phone.textContent = data.phone || '—';
            if (age) age.textContent = data.age ? data.age + ' years' : '—';
            if (designationText) designationText.textContent = data.designation || 'Worker';

            if (balance) {
                const value = Number(data.balance) || 0;
                balance.textContent = money(value);
                balance.classList.toggle('negative', value < 0);
            }
        }

        function clearSelect(row, selector) {
            const element = selectIn(row, selector);
            if (!element) {
                return;
            }

            if (element.tomselect) {
                element.tomselect.clear(true);
            } else {
                element.value = '';
            }
        }

        function resetRow(row) {
            row.dataset.itemId = '';
            row.dataset.originalArticle = '';
            row.dataset.rateStd = '0';
            row.dataset.ratePlus = '0';

            const itemIdInput = selectIn(row, '[data-item-id-input]');
            if (itemIdInput) {
                itemIdInput.value = '';
            }

            clearSelect(row, '[data-article]');
            clearSelect(row, '[data-color]');

            row.querySelectorAll('[data-size]').forEach(function (input) {
                input.value = '';
                input.classList.remove('is-invalid');
            });

            const warning = selectIn(row, '[data-availability-warning]');
            if (warning) {
                warning.classList.add('d-none');
                warning.textContent = '';
            }
        }

        function renumber() {
            rows().forEach(function (row, index) {
                row.querySelectorAll('[name]').forEach(function (element) {
                    element.name = element.name.replace(/items\[[^\]]*\]/, 'items[' + index + ']');
                });

                const number = selectIn(row, '[data-row-number]');
                if (number) {
                    number.textContent = index + 1;
                }

                row.querySelectorAll('.size-cell').forEach(function (cell) {
                    const input = cell.querySelector('input');
                    const label = cell.querySelector('label');

                    if (input && input.dataset.size) {
                        input.id = 'size-' + index + '-' + input.dataset.size;
                    }

                    if (input && label) {
                        label.setAttribute('for', input.id);
                    }
                });
            });
        }

        function addRow() {
            if (!template) {
                return;
            }

            container.appendChild(template.content.cloneNode(true));
            const list = rows();
            const row = list[list.length - 1];

            renumber();

            row.querySelectorAll('select.tom-select').forEach(function (element) {
                if (window.HB && window.HB.initTomSelect) {
                    window.HB.initTomSelect(element);
                }
            });

            updateAll();

            const article = selectIn(row, '[data-article]');
            if (article && article.tomselect) {
                article.tomselect.focus();
            } else if (article) {
                article.focus();
            }

            row.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        function removeRow(row) {
            if (!row) {
                return;
            }

            if (rows().length <= 1) {
                resetRow(row);
            } else {
                row.querySelectorAll('select').forEach(function (element) {
                    if (element.tomselect) {
                        element.tomselect.destroy();
                    }
                });
                row.remove();
            }

            renumber();
            updateAll();
        }

        function validate() {
            const errors = [];
            const list = rows();
            const seen = {};
            const cfg = availabilityConfig();

            if (!employeeSelect || !employeeSelect.value) {
                errors.push('Select the employee who did this work.');
            }

            if (!list.length) {
                errors.push('Add at least one production item.');
            }

            list.forEach(function (row, index) {
                const rowNumber = index + 1;
                const articleSelect = selectIn(row, '[data-article]');
                const colorSelect = selectIn(row, '[data-color]');
                const articleId = articleSelect ? articleSelect.value : '';
                const colorId = colorSelect ? colorSelect.value : '';
                let total = 0;

                ALL_SIZES.forEach(function (size) {
                    const input = selectIn(row, '[data-size="' + size + '"]');
                    total += piecesForSize(size, input ? input.value : 0);
                });

                if (!articleId) {
                    errors.push('Row ' + rowNumber + ': select an article.');
                }

                if (!colorId) {
                    errors.push('Row ' + rowNumber + ': select a color.');
                }

                if (total <= 0) {
                    errors.push('Row ' + rowNumber + ': enter quantity in at least one size.');
                }

                if (articleId && !getRate(row)) {
                    errors.push('Row ' + rowNumber + ': rate is not defined for this article in Rate Master.');
                }

                if (articleId && colorId) {
                    const key = articleId + '-' + colorId;

                    if (seen[key]) {
                        errors.push('Row ' + rowNumber + ': this article and color is already added in row ' + seen[key] + '.');
                    } else {
                        seen[key] = rowNumber;
                    }
                }

                if (hasAvailability && articleId && colorId) {
                    const data = getAvailability(row);
                    const availSizes = data ? data[cfg.key] : null;

                    ALL_SIZES.forEach(function (size) {
                        const input = selectIn(row, '[data-size="' + size + '"]');
                        const pieces = piecesForSize(size, input ? input.value : 0);

                        if (pieces <= 0) {
                            return;
                        }

                        const max = availSizes ? Number(availSizes[size] || 0) : 0;

                        if (pieces > max) {
                            const entered = num(input ? input.value : 0);
                            const detail = STD_SIZES.indexOf(size) !== -1
                                ? ' (' + entered + ' dz = ' + pieces + ' pcs)'
                                : '';

                            errors.push('Row ' + rowNumber + ': size ' + size + ' has only ' + max + ' pcs available to ' + cfg.verb + detail + '.');
                        }
                    });
                }
            });

            return errors;
        }

        function showErrors(errors) {
            if (!clientErrors) {
                return;
            }

            clientErrors.innerHTML = '<strong><i class="bi bi-exclamation-triangle"></i> Please fix these items:</strong><ul>' +
                errors.map(function (error) {
                    return '<li>' + escapeHtml(error) + '</li>';
                }).join('') +
                '</ul>';
            clientErrors.style.display = 'block';
            clientErrors.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }

        container.addEventListener('input', function (event) {
            if (event.target.matches('[data-size]')) {
                updateAll();
            }
        });

        container.addEventListener('change', function (event) {
            if (event.target.matches('[data-article], [data-color]')) {
                updateAll();
            }
        });

        container.addEventListener('click', function (event) {
            const removeButton = event.target.closest('[data-remove-row]');

            if (!removeButton) {
                return;
            }

            removeRow(removeButton.closest('[data-row]'));
        });

        if (addButton) {
            addButton.addEventListener('click', addRow);
        }

        if (employeeSelect) {
            employeeSelect.addEventListener('change', updateEmployee);
        }

        form.addEventListener('submit', function (event) {
            const errors = validate();

            if (errors.length) {
                event.preventDefault();
                showErrors(errors);
                return;
            }

            if (clientErrors) {
                clientErrors.style.display = 'none';
            }

            if (saveButton) {
                saveButton.disabled = true;
                saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving…';
            }
        });

        updateEmployee();
        renumber();
        updateAll();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
})();
