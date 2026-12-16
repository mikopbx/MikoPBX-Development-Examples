{#
  Secret page of ModuleExampleAcl. Granted to nobody in the ACL, so only the
  built-in 'admins' role reaches it; a limited role gets the 401 page.
#}
<div class="ui warning message">
    {{ t._('module_example_acl_SecretPageWarning') }}
</div>

<form method="post" action="module-example-acl/secret-page/save" role="form"
      class="ui large form" id="module-example-acl-form">

    <div class="four wide field">
        <label for="limited_group_id">{{ t._('module_example_acl_LimitedGroupIdLabel') }}</label>
        {{ form.render('limited_group_id') }}
    </div>
    <p>{{ t._('module_example_acl_LimitedGroupIdHint') }}</p>

    {{ partial("partials/submitbutton",['indexurl':'module-example-acl/module-example-acl/index']) }}
</form>
