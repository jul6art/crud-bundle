<?php $d = $entity->snake; $r = $route['name']; ?>
{% extends 'admin/layout.html.twig' %}
{% trans_default_domain '<?= $d ?>' %}

{% block title %}{{ '<?= $d ?>.new.title'|trans }} · {{ admin_branding().name }}{% endblock %}

{% block content %}
    <div class="max-w-3xl">
        <div class="mb-6">
            <nav class="text-xs text-slate-400 dark:text-slate-500 mb-3">
                <a href="{{ path('<?= $r ?>_index') }}" class="hover:text-slate-700 dark:hover:text-slate-300">{{ '<?= $d ?>.list.title'|trans }}</a>
                <span class="mx-2">/</span><span class="text-slate-600 dark:text-slate-400">{{ '<?= $d ?>.new.title'|trans }}</span>
            </nav>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-slate-100">{{ '<?= $d ?>.new.title'|trans }}</h1>
        </div>

        <div class="form-panel">
            {{ include('<?= substr($targets['screen_form'], \strlen('templates/')) ?>', {cancel_path: path('<?= $r ?>_index')}) }}
        </div>
    </div>
{% endblock %}
