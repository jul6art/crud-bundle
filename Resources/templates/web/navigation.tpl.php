{# In the navigation, under the attribute that opens the list: #}
{% if is_granted('<?= $entity->upper ?>_LIST') %}
    <a href="{{ path('<?= $route['name'] ?>_index') }}" class="nav-link">{{ '<?= $entity->snake ?>.nav.list'|trans({}, '<?= $entity->snake ?>') }}</a>
{% endif %}
