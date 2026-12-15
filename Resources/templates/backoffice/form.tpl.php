<?php
$autocomplete = (array) ($options['autocomplete'] ?? []);
$types = [];
$lines = [];
$ui = static fn (string $short): string => 'Jul6Art\\UiBundle\\Form\\Type\\'.$short;
$has = static fn (string $class): bool => class_exists($class);
foreach ($entity->editableFields() as $field) {
    if (null === $entity->setter($field)) {
        continue; // nothing to write it with: left out rather than refused at submission
    }
    $opts = ["'label' => '".$entity->snake.'.field.'.$str->asSnakeCase($field->name)."'"];
    if (!$field->isRequired() || 'boolean' === $field->kind) {
        $opts[] = "'required' => false";
    } elseif (\in_array($field->kind, ['string', 'email', 'url', 'phone', 'text'], true)) {
        // A field left empty reaches a `string` setter as '', and NotBlank says why: never null,
        // which a typed setter refuses with an error page.
        $opts[] = "'empty_data' => ''";
    }
    switch ($field->kind) {
        case 'email': $type = $has($ui('CustomEmailType')) ? $ui('CustomEmailType') : 'Symfony\\Component\\Form\\Extension\\Core\\Type\\EmailType'; break;
        case 'url': $type = $has($ui('CustomUrlType')) ? $ui('CustomUrlType') : 'Symfony\\Component\\Form\\Extension\\Core\\Type\\UrlType'; break;
        case 'phone': $type = $has($ui('CustomPhoneType')) ? $ui('CustomPhoneType') : 'Symfony\\Component\\Form\\Extension\\Core\\Type\\TelType'; break;
        case 'text': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\TextareaType'; break;
        case 'integer': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\IntegerType'; break;
        case 'money':
            if ($has($ui('CustomMoneyType'))) {
                $type = $ui('CustomMoneyType');
                $opts[] = "'divisor' => 100";
            } else {
                $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\MoneyType';
                $opts[] = "'divisor' => 100";
                $opts[] = "'input' => 'integer'";
            }
            break;
        case 'decimal': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\NumberType'; $opts[] = "'input' => 'string'"; $opts[] = "'scale' => ".($field->scale ?? 2); break;
        case 'float': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\NumberType'; break;
        case 'boolean': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\CheckboxType'; break;
        case 'date': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\DateType'; $opts[] = "'widget' => 'single_text'"; $opts[] = "'input' => 'datetime_immutable'"; break;
        case 'datetime': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\DateTimeType'; $opts[] = "'widget' => 'single_text'"; $opts[] = "'input' => 'datetime_immutable'"; break;
        case 'time': $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\TimeType'; $opts[] = "'widget' => 'single_text'"; $opts[] = "'input' => 'datetime_immutable'"; break;
        case 'enum':
            $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\EnumType';
            $opts[] = "'class' => ".$field->targetShort().'::class';
            $opts[] = "'choice_label' => static fn (".$field->targetShort().' $case): string => \''.$entity->snake.'.enum.'.$str->asSnakeCase($field->name).".'.\$case->value";
            $types[] = (string) $field->enum;
            break;
        case 'relation':
        case 'collection':
            if (\in_array($field->name, $autocomplete, true) && $has($ui('AutocompleteEntityType'))) {
                $type = $ui('AutocompleteEntityType');
                $opts[] = "'autocomplete_url' => '/api/".$str->asSnakeCase($str->pluralize((string) $field->targetShort()))."'";
                $opts[] = "'text_key' => '".$field->targetDisplay()."'";
            } else {
                $type = 'Symfony\\Bridge\\Doctrine\\Form\\Type\\EntityType';
            }
            $opts[] = "'class' => ".$field->targetShort().'::class';
            $opts[] = "'choice_label' => '".$field->targetDisplay()."'";
            if ($field->isCollection) {
                $opts[] = "'multiple' => true";
                $opts[] = "'by_reference' => false";
            }
            $types[] = (string) $field->target;
            break;
        default: $type = 'Symfony\\Component\\Form\\Extension\\Core\\Type\\TextType';
    }
    // Select2 comes from ui-bundle's extension, on every <select>; a required one cannot be cleared.
    if (\in_array($field->kind, ['enum', 'relation', 'collection'], true) && $field->isRequired()) {
        $opts[] = "'attr' => ['data-ui--select2-allow-clear-value' => 'false']";
    }
    $types[] = $type;
    $short = substr($type, (int) strrpos('\\'.$type, '\\'));
    $lines[] = [$field->name, $short, $opts];
}
echo "<?php\n";
?>

declare(strict_types=1);

namespace <?= $namespace ?>;

<?= $uses->of($entity->class, 'Symfony\Component\Form\AbstractType', 'Symfony\Component\Form\FormBuilderInterface', 'Symfony\Component\OptionsResolver\OptionsResolver', ...$types) ?>

/**
 * The form of <?= $entity->short ?>: the only door before persistence, so every column has its
 * constraint on the entity (NOT NULL → NotBlank, length → Length) and no SQL error reaches a screen.
 *
 * @extends AbstractType<<?= $entity->short ?>>
 */
final class <?= $class_name ?> extends AbstractType
{
    #[\Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
<?php foreach ($lines as [$name, $short, $opts]): ?>
            ->add('<?= $name ?>', <?= $short ?>::class, [
<?php foreach ($opts as $opt): ?>
                <?= $opt ?>,
<?php endforeach; ?>
            ])
<?php endforeach; ?>
        ;
    }

    #[\Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => <?= $entity->short ?>::class,
            'translation_domain' => '<?= $entity->snake ?>',
        ]);
    }
}
