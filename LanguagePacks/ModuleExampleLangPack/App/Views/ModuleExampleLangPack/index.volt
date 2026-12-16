{#
  ModuleExampleLangPack page. Every visible string below is a translation key
  resolved with t._() in the interface language. Nothing is hard-coded.
#}

{# 1. Which locale file serves this page right now #}
<div class="ui info message" id="module-example-lang-pack-status">
    <div class="header">{{ t._('module_example_lang_pack_StatusHeader') }}</div>
    <p>{{ t._('module_example_lang_pack_InterfaceLanguage', ['lang': interfaceLanguage]) }}</p>
    <p>{{ t._('module_example_lang_pack_ModuleLocales', ['locales': moduleLocales]) }}</p>
    {% if moduleHasLocale %}
        <p id="module-example-lang-pack-locale-state" data-state="translated">
            {{ t._('module_example_lang_pack_LocaleTranslated', ['lang': interfaceLanguage]) }}
        </p>
    {% else %}
        {# fr, es, ...: the module has no Messages/<lang>.php, so the Core
           uses the module's en.php. This very sentence is shown in English. #}
        <p id="module-example-lang-pack-locale-state" data-state="fallback">
            {{ t._('module_example_lang_pack_LocaleFallback', ['lang': interfaceLanguage]) }}
        </p>
    {% endif %}
</div>

{# 2. A form whose validation message follows the interface language #}
<form method="post" action="module-example-lang-pack/module-example-lang-pack/save" role="form"
      class="ui large form" id="module-example-lang-pack-form">
    {{ form.render('id') }}

    <div class="ten wide required field">
        <label for="display_name">{{ t._('module_example_lang_pack_DisplayNameLabel') }}</label>
        {{ form.render('display_name') }}
    </div>
    <p>{{ t._('module_example_lang_pack_DisplayNameHint') }}</p>

    {{ partial("partials/submitbutton", ['indexurl': '']) }}
</form>

<div class="ui hidden clearing divider"></div>

{# 3. What a missing key looks like. The key below is NOT defined in any
      Messages/*.php on purpose. t._() returns the key itself, and the
      JavaScript globalTranslate proxy does the same. #}
<div class="ui yellow message" id="module-example-lang-pack-missing-key">
    <div class="header">{{ t._('module_example_lang_pack_MissingKeyHeader') }}</div>
    <p>{{ t._('module_example_lang_pack_MissingKeyExplanation') }}</p>
    <p>Volt: <code id="missing-key-volt">{{ t._('module_example_lang_pack_ThisKeyIsMissingOnPurpose') }}</code></p>
    <p>JavaScript: <code id="missing-key-js"></code></p>
</div>
