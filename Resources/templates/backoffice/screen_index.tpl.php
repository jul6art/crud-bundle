<?php
$d = $entity->snake;
$r = $route['name'];
$api = '_api_/'.$entity->pluralSnake.'{._format}_get_collection';
$searchable = json_encode(array_map(static fn ($field): string => $field->name, $entity->searchFields()));
?>
{#
    The <?= $entity->short ?> list.

    Nothing is loaded server-side: the table reads the API Platform collection, which pages,
    sorts, searches and filters. ⚠️ The includes go INSIDE the <table> tag: they print
    attributes. Without `_csrf`, no POST action is allowed.
#}
{% extends 'admin/layout.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.list.title'|trans }} · {{ admin_branding().name }}{% endblock %}
{% block container_class %}max-w-full{% endblock %}

{% block content %}
    <div class="flex items-start md:items-center justify-between mb-6 flex-col md:flex-row">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ '<?= $d ?>.list.title'|trans }}</h1>
            <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">{{ '<?= $d ?>.list.subtitle'|trans }}</p>
        </div>
        <div class="flex items-center gap-2 mt-2">
<?php if ($bricks->has('export')): ?>
            <a href="{{ path('<?= $r ?>_export') }}" class="btn-secondary">
                <i class="fa-solid fa-file-csv"></i> {{ '<?= $d ?>.list.export'|trans }}
            </a>
<?php endif; ?>
            {% if is_granted(constant('<?= str_replace('\\', '\\\\', $root) ?>\\Security\\PermissionCodes::<?= $entity->upper ?>_CREATE')) %}
                <a href="{{ path('<?= $r ?>_new') }}" class="btn-primary">
                    <i class="fa-solid fa-plus"></i> {{ '<?= $d ?>.list.create'|trans }}
                </a>
            {% endif %}
        </div>
    </div>

    <div class="panel overflow-x-auto">
        <table class="min-w-full text-sm"
               data-controller="{{ datatable_stimulus() }}"
               data-{{ datatable_stimulus() }}-api-url-value="{{ path('<?= $api ?>') }}"
               data-{{ datatable_stimulus() }}-columns-value="{{ columns_config|json_encode|e('html_attr') }}"
               data-{{ datatable_stimulus() }}-filters-value="{{ filters_config|json_encode|e('html_attr') }}"
               data-{{ datatable_stimulus() }}-actions-value="{{ actions_config|json_encode|e('html_attr') }}"
               data-{{ datatable_stimulus() }}-actions-display-value="dropdown"
               data-{{ datatable_stimulus() }}-searchable-fields-value='<?= $searchable ?>'
               data-{{ datatable_stimulus() }}-default-order-value='[[0, "desc"]]'
               data-{{ datatable_stimulus() }}-page-length-value="25"
               data-{{ datatable_stimulus() }}-language-value="{{ app.request.locale }}"
               {{ include('@Datatable/datatable/_preferences.html.twig', {key: '<?= $d ?>'}) }}
               {{ include('@Datatable/datatable/_csrf.html.twig') }}>
            <thead>
                <tr>
                    {% for column in columns_config %}<th>{{ column.title }}</th>{% endfor %}
                    {% if actions_config is not empty %}<th>{{ 'action.actions'|trans({}, 'messages') }}</th>{% endif %}
                </tr>
            </thead>
            <tbody><!-- DataTables fills it --></tbody>
        </table>
    </div>
{% endblock %}
