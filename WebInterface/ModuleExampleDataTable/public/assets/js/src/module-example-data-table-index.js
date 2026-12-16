/*
 * MikoPBX - free phone system for small business
 * Copyright © 2017-2026 Alexey Portnov and Nikolay Beketov
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with this program.
 * If not, see <https://www.gnu.org/licenses/>.
 */

/* global globalTranslate, SemanticLocalization, TokenManager, UserMessage */

/**
 * "Blocked callers" grid: a server-side DataTable bound to REST API v3.
 *
 * Every draw (page change, search, sort) is ONE GET request:
 *   GET /pbxcore/api/v3/module-example-data-table/blocked-callers
 *       ?limit=10&offset=10&search=7495&order=number&orderWay=ASC
 *   Authorization: Bearer <JWT>
 *
 * Two adapters do all the work:
 *   ajax.data    DataTables draw params -> v3 query params   (OUT)
 *   ajax.dataSrc PBXApiResult envelope  -> DataTables rows    (IN)
 */
const ModuleExampleDataTable = {
    apiUrl: '/pbxcore/api/v3/module-example-data-table/blocked-callers',

    /** Search debounce: one request after the user stops typing. */
    searchDelayMs: 500,

    $table: $('#blocked-callers-table'),
    $globalSearch: $('#global-search'),
    $addForm: $('#add-blocked-caller-form'),
    $addButton: $('#add-blocked-caller-button'),
    dataTable: null,

    initialize() {
        ModuleExampleDataTable.initializeDataTable();
        ModuleExampleDataTable.initializeSearch();
        ModuleExampleDataTable.initializeAddForm();
        ModuleExampleDataTable.initializeDelete();
    },

    initializeDataTable() {
        ModuleExampleDataTable.dataTable = ModuleExampleDataTable.$table.DataTable({
            serverSide: true, // the server pages, searches and sorts
            processing: true,
            pageLength: 10, // 32 seeded rows -> 4 pages
            lengthChange: false,
            searching: true, // keep the search API, but hide the built-in box:
            dom: 'rtip', // r=processing t=table i=info p=pager
            order: [[2, 'desc']], // newest first
            language: SemanticLocalization.dataTableLocalisation,

            // `data` is the field name in the API row AND the value sent as
            // `order` when the column is sorted. Keep both in sync with the
            // SORTABLE whitelist in GetListAction.php.
            // XSS: DataTables writes cell values with innerHTML by default.
            // number/comment are user input, so render them as plain text.
            columns: [
                { data: 'number', className: 'number-cell', render: $.fn.dataTable.render.text() },
                { data: 'comment', render: $.fn.dataTable.render.text() },
                { data: 'created_at', render: $.fn.dataTable.render.text() },
                { data: null, orderable: false, searchable: false, defaultContent: '' },
            ],

            ajax: {
                url: ModuleExampleDataTable.apiUrl,
                type: 'GET',

                // OUT: DataTables -> v3 query string. Only v3 names are sent,
                // so the request is readable in DevTools -> Network.
                data(d) {
                    const params = {
                        limit: d.length,
                        offset: d.start,
                    };
                    const search = d.search && d.search.value ? d.search.value.trim() : '';
                    if (search !== '') {
                        params.search = search;
                    }
                    if (d.order && d.order.length > 0) {
                        const column = d.columns[d.order[0].column];
                        if (column && column.data) {
                            params.order = column.data;
                            params.orderWay = d.order[0].dir.toUpperCase();
                        }
                    }
                    return params;
                },

                // IN: PBXApiResult -> rows. The success flag is `result`, not
                // `success`. recordsTotal / recordsFiltered size the pager.
                dataSrc(json) {
                    if (json.result === true) {
                        const total = (json.pagination && json.pagination.total) || 0;
                        json.recordsTotal = total;
                        json.recordsFiltered = total;
                        return json.data || [];
                    }
                    json.recordsTotal = 0;
                    json.recordsFiltered = 0;
                    if (json.messages) {
                        UserMessage.showMultiString(json.messages);
                    }
                    return [];
                },

                // AUTH: the browser is not localhost, so the endpoint needs a
                // JWT. Core token-manager.js (loaded on every cabinet page)
                // already wraps $.ajax to add it after window.tokenManagerReady
                // resolves; setting it here makes the dependency explicit.
                beforeSend(xhr) {
                    if (typeof TokenManager !== 'undefined' && TokenManager.accessToken) {
                        xhr.setRequestHeader('Authorization', `Bearer ${TokenManager.accessToken}`);
                    }
                },
            },

            // Action column: build the button with DOM methods, never by
            // concatenating row values into an HTML string.
            createdRow(row, data) {
                const $button = $('<button type="button" class="ui mini basic icon button delete-record"></button>')
                    .attr('data-id', data.id)
                    .attr('data-number', data.number)
                    .attr('title', globalTranslate.module_example_data_table_Delete)
                    .append('<i class="trash red icon"></i>');
                $('td', row).eq(3).empty().append($button);
            },
        });
    },

    /**
     * Debounced search: the request goes out searchDelayMs after the last
     * keystroke, not on every key. DataTables' own searchDelay works only for
     * its built-in box, which is hidden here (dom: 'rtip').
     */
    initializeSearch() {
        let timer = null;
        ModuleExampleDataTable.$globalSearch.on('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => {
                ModuleExampleDataTable.dataTable
                    .search(ModuleExampleDataTable.$globalSearch.val())
                    .draw(); // a new search always starts from page 1
            }, ModuleExampleDataTable.searchDelayMs);
        });
    },

    initializeAddForm() {
        ModuleExampleDataTable.$addForm.on('submit', (e) => {
            e.preventDefault();
            ModuleExampleDataTable.$addButton.addClass('loading disabled');
            $.ajax({
                url: ModuleExampleDataTable.apiUrl,
                method: 'POST',
                data: {
                    number: $('#new-number').val().trim(),
                    comment: $('#new-comment').val().trim(),
                },
                dataType: 'json',
            })
                .done((response) => {
                    if (response.result === true) {
                        ModuleExampleDataTable.$addForm.get(0).reset();
                        ModuleExampleDataTable.dataTable.ajax.reload(); // back to page 1
                    } else {
                        UserMessage.showMultiString(response.messages);
                    }
                })
                .fail((jqXHR) => {
                    const messages = (jqXHR.responseJSON && jqXHR.responseJSON.messages) || jqXHR.statusText;
                    UserMessage.showMultiString(messages);
                })
                .always(() => {
                    ModuleExampleDataTable.$addButton.removeClass('loading disabled');
                });
        });
    },

    initializeDelete() {
        ModuleExampleDataTable.$table.on('click', 'button.delete-record', (e) => {
            const $button = $(e.currentTarget);
            $button.addClass('loading disabled');
            $.ajax({
                url: `${ModuleExampleDataTable.apiUrl}/${$button.attr('data-id')}`,
                method: 'DELETE',
                dataType: 'json',
            })
                .done((response) => {
                    if (response.result !== true) {
                        UserMessage.showMultiString(response.messages);
                    }
                    // false = stay on the current page after the reload
                    ModuleExampleDataTable.dataTable.ajax.reload(null, false);
                })
                .fail((jqXHR) => {
                    const messages = (jqXHR.responseJSON && jqXHR.responseJSON.messages) || jqXHR.statusText;
                    UserMessage.showMultiString(messages);
                    $button.removeClass('loading disabled');
                });
        });
    },
};

$(document).ready(() => {
    ModuleExampleDataTable.initialize();
});
