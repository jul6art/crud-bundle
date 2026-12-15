<?php $d = $entity->snake; $r = $route['name']; $v = $entity->var; ?>
{% extends 'base.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.edit.title'|trans }}{% endblock %}

{% block body %}
    <div class="mx-auto max-w-xl">
        <h1 class="mb-6 text-2xl font-semibold text-slate-900">{{ '<?= $d ?>.edit.title'|trans }}</h1>

        <div class="card">
            {{ include('<?= substr($targets['screen_form'], \strlen('templates/')) ?>', {cancel_path: path('<?= $r ?>_show', {id: <?= $v ?>.<?= $entity->identifier ?>})}) }}
        </div>
    </div>
{% endblock %}
