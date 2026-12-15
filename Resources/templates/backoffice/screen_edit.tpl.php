<?php $d = $entity->snake; $r = $route['name']; $v = $entity->var; $label = $v.'.'.$entity->display(); ?>
{% extends 'admin/layout.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.edit.title'|trans }} · {{ admin_branding().name }}{% endblock %}

{% block content %}
    <div class="max-w-3xl">
        <div class="mb-6">
            <nav class="text-xs text-slate-400 dark:text-slate-500 mb-3">
                <a href="{{ path('<?= $r ?>_index') }}" class="hover:text-slate-700 dark:hover:text-slate-300">{{ '<?= $d ?>.list.title'|trans }}</a>
                <span class="mx-2">/</span><a href="{{ path('<?= $r ?>_show', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}" class="hover:text-slate-700 dark:hover:text-slate-300">{{ <?= $label ?> }}</a>
                <span class="mx-2">/</span><span class="text-slate-600 dark:text-slate-400">{{ '<?= $d ?>.edit.title'|trans }}</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ '<?= $d ?>.edit.title'|trans }}</h1>
        </div>

        <div class="form-panel">
            {{ include('<?= substr($targets['screen_form'], \strlen('templates/')) ?>', {cancel_path: path('<?= $r ?>_show', {id: <?= $v ?>.<?= $entity->identifier ?>})}) }}
        </div>
    </div>
{% endblock %}
