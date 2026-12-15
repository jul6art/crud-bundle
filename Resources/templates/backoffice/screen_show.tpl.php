<?php
$d = $entity->snake;
$r = $route['name'];
$v = $entity->var;
$title = $v.'.'.$entity->display();
$codes = str_replace('\\', '\\\\', $root).'\\\\Security\\\\PermissionCodes';
$value = static fn ($field): string => $display->value($field, $v, $d);
$shown = $display->shown($entity->fields, $entity->identifier);
?>
{#
    The record of a <?= $entity->short ?>, on admin-bundle's record page (`@Admin/record/_page.html.twig`).
    Each action is drawn under the permission that governs it: never a link answering 403.
#}
{% extends 'admin/layout.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ <?= $title ?> }} · {{ admin_branding().name }}{% endblock %}

{% block content %}
    <div class="max-w-4xl">
        {% embed '@Admin/record/_page.html.twig' %}
            {% trans_default_domain '<?= $d ?>' %}
            {% import '@Admin/record/_macros.html.twig' as record %}

            {% block record_breadcrumb %}
                <nav class="text-xs text-slate-400 dark:text-slate-500">
                    <a href="{{ path('<?= $r ?>_index') }}" class="hover:text-slate-700 dark:hover:text-slate-300">{{ '<?= $d ?>.list.title'|trans }}</a>
                    <span class="mx-2">/</span><span class="text-slate-600 dark:text-slate-400">{{ <?= $title ?> }}</span>
                </nav>
            {% endblock %}

            {% block record_title %}{{ <?= $title ?> }}{% endblock %}

            {% block record_actions %}
                {% if is_granted(constant('<?= $codes ?>::<?= $entity->upper ?>_UPDATE')) %}
                    <a href="{{ path('<?= $r ?>_edit', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}" class="btn-secondary">
                        <i class="fa-solid fa-pen-to-square"></i> {{ 'action.edit'|trans({}, 'messages') }}
                    </a>
                {% endif %}
                {% if is_granted(constant('<?= $codes ?>::<?= $entity->upper ?>_DELETE')) %}
                    <form method="post" action="{{ path('<?= $r ?>_delete', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}"
                          data-controller="ui--modal"
                          data-action="submit->ui--modal#intercept"
                          data-ui--modal-title-value="{{ 'action.delete'|trans({}, 'messages') }}"
                          data-ui--modal-message-value="{{ '<?= $d ?>.confirm.delete'|trans }}"
                          data-ui--modal-confirm-label-value="{{ 'action.delete'|trans({}, 'messages') }}"
                          data-ui--modal-cancel-label-value="{{ 'action.cancel'|trans({}, 'messages') }}"
                          data-ui--modal-confirm-variant-value="danger">
                        <input type="hidden" name="_token" value="{{ csrf_token('datatable_action') }}">
                        <button type="submit" class="btn-danger">
                            <i class="fa-solid fa-trash"></i> {{ 'action.delete'|trans({}, 'messages') }}
                        </button>
                    </form>
                {% endif %}
            {% endblock %}

            {% block record_main %}
                <div class="panel p-6" data-preview-keep>
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-slate-700 dark:text-slate-300 mb-4">{{ '<?= $d ?>.show.info_title'|trans }}</h2>
                    {{ record.properties([
<?php foreach ($shown as $field): ?>
                        {label: '<?= $d ?>.field.<?= $str->asSnakeCase($field->name) ?>'|trans, value: <?= $value($field) ?>},
<?php endforeach; ?>
                    ], {visible: <?= max(6, \count($shown)) ?>}) }}
                </div>
            {% endblock %}
        {% endembed %}
    </div>
{% endblock %}
