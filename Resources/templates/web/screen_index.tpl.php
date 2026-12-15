<?php
$d = $entity->snake;
$r = $route['name'];
$listed = array_values(array_filter($entity->listFields(), static fn ($field): bool => $field->name !== $entity->identifier));
$v = $entity->var;
?>
{% extends 'base.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.list.title'|trans }}{% endblock %}

{% block body %}
    <div class="mb-6 flex flex-wrap items-center gap-3">
        <h1 class="mr-auto text-2xl font-semibold text-slate-900">{{ '<?= $d ?>.list.title'|trans }}</h1>
        {% if is_granted('<?= $entity->upper ?>_CREATE') %}
            <a href="{{ path('<?= $r ?>_new') }}" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> {{ '<?= $d ?>.list.create'|trans }}
            </a>
        {% endif %}
    </div>

    <div class="overflow-x-auto rounded-xl border border-slate-200 bg-white shadow-sm">
        <table class="min-w-full divide-y divide-slate-200 text-sm">
            <thead class="bg-slate-50 text-left text-xs font-semibold tracking-wide text-slate-500 uppercase">
                <tr>
<?php foreach ($listed as $field): ?>
                    <th class="px-4 py-3">{{ '<?= $d ?>.field.<?= $str->asSnakeCase($field->name) ?>'|trans }}</th>
<?php endforeach; ?>
                    <th class="px-4 py-3 text-right">{{ '<?= $d ?>.show.actions'|trans }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                {% for <?= $v ?> in <?= $entity->plural ?> %}
                    <tr class="hover:bg-slate-50">
<?php foreach ($listed as $field): ?>
                        <td class="px-4 py-3">{{ <?= $display->value($field, $v, $d) ?> }}</td>
<?php endforeach; ?>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ path('<?= $r ?>_show', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}" class="nav-link" title="{{ '<?= $entity->snake ?>.action.show'|trans({}, '<?= $entity->snake ?>') }}">
                                    <i class="fa-solid fa-eye"></i>
                                </a>
                                {% if is_granted('<?= $entity->upper ?>_EDIT', <?= $v ?>) %}
                                    <a href="{{ path('<?= $r ?>_edit', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}" class="nav-link" title="{{ '<?= $entity->snake ?>.action.edit'|trans({}, '<?= $entity->snake ?>') }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                {% endif %}
                            </div>
                        </td>
                    </tr>
                {% else %}
                    <tr>
                        <td colspan="<?= \count($listed) + 1 ?>" class="px-4 py-6 text-center text-slate-500">{{ '<?= $d ?>.list.empty'|trans }}</td>
                    </tr>
                {% endfor %}
            </tbody>
        </table>
    </div>

    {% if pages > 1 %}
        <nav class="mt-4 flex justify-between text-sm">
            {% if page > 1 %}<a href="{{ path('<?= $r ?>_index', {page: page - 1}) }}" class="btn btn-secondary">{{ '<?= $d ?>.list.previous'|trans }}</a>{% else %}<span></span>{% endif %}
            {% if page < pages %}<a href="{{ path('<?= $r ?>_index', {page: page + 1}) }}" class="btn btn-secondary">{{ '<?= $d ?>.list.next'|trans }}</a>{% endif %}
        </nav>
    {% endif %}
{% endblock %}
