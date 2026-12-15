// In DefaultRolePermissions::map(), under the role that should hold them:
PermissionCodes::<?= $entity->upper ?>_READ,
PermissionCodes::<?= $entity->upper ?>_CREATE,
PermissionCodes::<?= $entity->upper ?>_UPDATE,
PermissionCodes::<?= $entity->upper ?>_DELETE,
// Then seed them where the project seeds its permissions (acl:permissions:seed, a migration).
