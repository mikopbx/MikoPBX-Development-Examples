<form method="post" action="module-example-integration/module-example-integration/save" role="form"
      class="ui large form" id="module-example-integration-form">

    {{ form.render('id') }}

    <div class="ui segment">
        <div class="field">
            <div class="ui toggle checkbox">
                {{ form.render('webhook_enabled') }}
                <label>{{ t._('module_integration_WebhookEnabled') }}</label>
            </div>
        </div>

        <div class="ten wide field">
            <label>{{ t._('module_integration_WebhookUrl') }}
                <i class="small info circle icon popup"
                   data-content="{{ t._('module_integration_WebhookUrlInfo') }}"
                   data-variation="wide"></i>
            </label>
            {{ form.render('webhook_url') }}
        </div>

        <div class="ten wide field">
            <label>{{ t._('module_integration_WebhookToken') }}</label>
            {{ form.render('webhook_token') }}
        </div>
    </div>

    <div class="ten wide field">
        <label>{{ t._('module_integration_SinkPath') }}
            <i class="small info circle icon popup"
               data-content="{{ t._('module_integration_SinkPathInfo') }}"
               data-variation="wide"></i>
        </label>
        {{ form.render('sink_path') }}
    </div>

    <div class="field">
        <button type="button" class="ui basic button" id="send-test-event">
            <i class="paper plane outline icon"></i>
            {{ t._('module_integration_SendTestEvent') }}
        </button>
        <div class="ui hidden message" id="test-event-result"></div>
    </div>

    {{ partial("partials/submitbutton", ['indexurl': '']) }}
</form>
