<?php $v = $entity->var; $d = $entity->snake; ?>
{# Deleting a <?= $entity->short ?>: the button is drawn only when the voter allows it, and the
   confirmation goes through the modal (assets/controllers/confirm_controller.js). #}
{% if is_granted('<?= $entity->upper ?>_DELETE', <?= $v ?>) %}
    <form method="post" action="{{ path('<?= $route['name'] ?>_delete', {id: <?= $v ?>.<?= $entity->identifier ?>}) }}"
          data-controller="confirm" data-action="submit->confirm#request">
        <input type="hidden" name="_token" value="{{ csrf_token('delete-<?= $entity->kebab ?>-' ~ <?= $v ?>.<?= $entity->identifier ?>) }}">

        <button type="submit" class="btn btn-danger">
            <i class="fa-solid fa-trash"></i> {{ '<?= $entity->snake ?>.action.delete'|trans({}, '<?= $entity->snake ?>') }}
        </button>

        {{ include('partials/_confirm_dialog.html.twig', {
            dialog_id: 'confirm-delete-<?= $entity->kebab ?>-' ~ <?= $v ?>.<?= $entity->identifier ?>,
            title: '<?= $entity->snake ?>.action.delete'|trans({}, '<?= $entity->snake ?>'),
            message: '<?= $d ?>.confirm.delete'|trans({}, '<?= $d ?>'),
            confirm_label: '<?= $entity->snake ?>.action.delete'|trans({}, '<?= $entity->snake ?>'),
            confirm_icon: 'fa-trash',
        }, with_context=false) }}
    </form>
{% endif %}
