<?php $fields = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field))); ?>
{% trans_default_domain '<?= $entity->snake ?>' %}
{{ form_start(form) }}
    {{ form_errors(form) }}
<?php foreach ($fields as $field): ?>
    {{ form_row(form.<?= $field->name ?>) }}
<?php endforeach; ?>

    <div class="flex gap-2">
        <button type="submit" class="btn btn-primary">
            <i class="fa-solid fa-check"></i> {{ '<?= $entity->snake ?>.action.save'|trans({}, '<?= $entity->snake ?>') }}
        </button>
        <a href="{{ cancel_path }}" class="btn btn-secondary">{{ '<?= $entity->snake ?>.action.cancel'|trans({}, '<?= $entity->snake ?>') }}</a>
    </div>
{{ form_end(form) }}
