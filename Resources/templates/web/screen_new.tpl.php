<?php $d = $entity->snake; $r = $route['name']; ?>
{% extends 'base.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.new.title'|trans }}{% endblock %}

{% block body %}
    <div class="mx-auto max-w-xl">
        <h1 class="mb-6 text-2xl font-semibold text-slate-900">{{ '<?= $d ?>.new.title'|trans }}</h1>

        <div class="card">
            {{ include('<?= substr($targets['screen_form'], \strlen('templates/')) ?>', {cancel_path: path('<?= $r ?>_index')}) }}
        </div>
    </div>
{% endblock %}
