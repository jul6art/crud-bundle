<?php
$fields = array_values(array_filter($entity->editableFields(), static fn ($field): bool => null !== $entity->setter($field)));
$wide = static fn ($field): bool => \in_array($field->kind, ['text', 'collection'], true);
?>
{#
    The fields of <?= $entity->short ?>, shared by the creation and the edition: one place to
    lay them out. The global errors first — a class constraint or a UniqueEntity shows nowhere else.
#}
{% trans_default_domain '<?= $entity->snake ?>' %}
{{ form_start(form, {attr: {class: 'form-grid'}}) }}
    {{ form_errors(form) }}

    <fieldset class="form-fieldset">
        <legend>{{ '<?= $entity->snake ?>.section.main'|trans }}</legend>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
<?php foreach ($fields as $field): if (!$wide($field)): ?>
            {{ form_row(form.<?= $field->name ?>) }}
<?php endif; endforeach; ?>
        </div>
<?php foreach ($fields as $field): if ($wide($field)): ?>
        {{ form_row(form.<?= $field->name ?>) }}
<?php endif; endforeach; ?>
    </fieldset>

    <div class="form-actions">
        <button type="submit" class="btn-primary">
            <i class="fa-solid fa-floppy-disk"></i> {{ 'action.save'|trans({}, 'messages') }}
        </button>
        <a href="{{ cancel_path }}" class="btn-secondary">
            <i class="fa-solid fa-xmark"></i> {{ 'action.cancel'|trans({}, 'messages') }}
        </a>
    </div>
{{ form_end(form) }}
