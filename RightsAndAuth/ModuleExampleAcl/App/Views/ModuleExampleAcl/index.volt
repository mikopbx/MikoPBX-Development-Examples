{#
  Public page of ModuleExampleAcl.

  - notes:             only the rows the caller may see (filtered in the controller);
  - canOpenSecretPage: result of the same ACL check the dispatcher runs.
    Hiding the link is cosmetics; the ACL is what protects the secret page.
#}
<div class="ui info message">
    {{ t._('module_example_acl_CurrentRole') }}: <code id="module-example-acl-role">{{ currentRole|e }}</code>
</div>

<table class="ui selectable compact celled table" id="module-example-acl-notes">
    <thead>
    <tr>
        <th>{{ t._('module_example_acl_ColumnNote') }}</th>
        <th>{{ t._('module_example_acl_ColumnOwner') }}</th>
    </tr>
    </thead>
    <tbody>
    {% for note in notes %}
        <tr data-note-id="{{ note['id'] }}">
            <td>{{ note['note_text']|e }}</td>
            <td>
                {% if note['access_group_id'] == '' %}
                    {{ t._('module_example_acl_OwnerPublic') }}
                {% elseif note['access_group_id'] == '-1' %}
                    {{ t._('module_example_acl_OwnerAdmins') }}
                {% else %}
                    {{ t._('module_example_acl_OwnerGroup') }} {{ note['access_group_id']|e }}
                {% endif %}
            </td>
        </tr>
    {% else %}
        <tr>
            <td colspan="2">{{ t._('module_example_acl_NoNotes') }}</td>
        </tr>
    {% endfor %}
    </tbody>
</table>

{% if canOpenSecretPage %}
    {{ link_to("module-example-acl/secret-page/index", '<i class="lock icon"></i> '~t._('module_example_acl_OpenSecretPage'), "class": "ui blue button", "id": "module-example-acl-secret-link") }}
{% endif %}
