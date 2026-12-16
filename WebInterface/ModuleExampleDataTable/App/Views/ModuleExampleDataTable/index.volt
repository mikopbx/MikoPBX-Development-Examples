{#
  Static shell of the grid. The <tbody> stays empty: DataTables fills it with
  rows from GET /pbxcore/api/v3/module-example-data-table/blocked-callers.
  Logic lives in public/assets/js/src/module-example-data-table-index.js.
#}
<form class="ui form segment" id="add-blocked-caller-form">
    <div class="fields">
        <div class="five wide field">
            <label for="new-number">{{ t._('module_example_data_table_ColumnNumber') }}</label>
            <input type="text" id="new-number" name="number" placeholder="+74951234567" autocomplete="off">
        </div>
        <div class="eight wide field">
            <label for="new-comment">{{ t._('module_example_data_table_ColumnComment') }}</label>
            <input type="text" id="new-comment" name="comment" maxlength="255" autocomplete="off">
        </div>
        <div class="three wide field">
            <label>&nbsp;</label>
            <button type="submit" class="ui blue fluid button" id="add-blocked-caller-button">
                <i class="add icon"></i> {{ t._('module_example_data_table_AddNewRecord') }}
            </button>
        </div>
    </div>
</form>

<div class="ui fluid left icon input">
    <i class="search icon"></i>
    <input type="search" id="global-search" autocomplete="off"
           placeholder="{{ t._('module_example_data_table_SearchPlaceholder') }}">
</div>

<table id="blocked-callers-table" class="ui small very compact single line selectable table">
    <thead>
    <tr>
        {# Order and count must match `columns` in the JS. #}
        <th class="four wide">{{ t._('module_example_data_table_ColumnNumber') }}</th>
        <th class="eight wide">{{ t._('module_example_data_table_ColumnComment') }}</th>
        <th class="three wide">{{ t._('module_example_data_table_ColumnCreatedAt') }}</th>
        <th class="collapsing"></th>
    </tr>
    </thead>
    <tbody></tbody>
</table>
