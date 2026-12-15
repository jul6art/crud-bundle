<?php $d = $entity->snake; $r = $route['name']; $v = $entity->var; $title = $v.'.'.$entity->display(); ?>
{% extends 'base.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ <?= $title ?> }}{% endblock %}

{% block body %}
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-6 text-2xl font-semibold text-slate-900">{{ <?= $title ?> }}</h1>

        <div class="card">
            <dl class="divide-y divide-slate-100">
<?php foreach ($display->shown($entity->fields, $entity->identifier) as $field): ?>
                <div class="flex justify-between gap-4 py-3 text-sm">
                    <dt class="text-slate-500">{{ '<?= $d ?>.field.<?= $str->asSnakeCase($field->name) ?>'|trans }}</dt>
                    <dd class="font-medium text-slate-900">{{ <?= $display->value($field, $v, $d) ?> }}</dd>
                </div>
<?php endforeach; ?>
            </dl>

            <div class="mt-6 flex flex-wrap gap-2">
                {% if is_granted('<?= $entity->upper ?>_EDIT', <?= $v ?>) %}
                    <a href="{{ path('<?= $r ?>_edit', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}" class="btn btn-primary">
                        <i class="fa-solid fa-pen"></i> {{ '<?= $entity->snake ?>.action.edit'|trans({}, '<?= $entity->snake ?>') }}
                    </a>
                {% endif %}
                <a href="{{ path('<?= $r ?>_index') }}" class="btn btn-secondary">{{ '<?= $d ?>.show.back'|trans }}</a>
                {{ include('<?= substr($targets['screen_delete_form'], \strlen('templates/')) ?>') }}
            </div>
        </div>
    </div>
{% endblock %}
