// In DefaultRolePermissions::map(), under the role that should hold them:
<?= $codes['short'] ?>::<?= $entity->upper ?>_READ,
<?= $codes['short'] ?>::<?= $entity->upper ?>_CREATE,
<?= $codes['short'] ?>::<?= $entity->upper ?>_UPDATE,
<?= $codes['short'] ?>::<?= $entity->upper ?>_DELETE,
// Then seed them where the project seeds its permissions (acl:permissions:seed, a migration).
