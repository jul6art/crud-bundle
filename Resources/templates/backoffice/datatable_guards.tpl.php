// In providers() of tests/DataTable/SortFieldMappingTest.php AND of DateRangeFilterMappingTest.php —
// the list is explicit on purpose, so that a table forgotten there shows in review:
yield '<?= $entity->pluralSnake ?>' => [\<?= $classes->fqcn('datatable') ?>::class, \<?= $entity->class ?>::class];
