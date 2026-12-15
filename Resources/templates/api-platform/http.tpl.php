<?php $path = rtrim((string) $options['route_prefix'], '/').'/'.$entity->pluralSnake; // API Platform's own path segment ?>
# <?= $entity->short ?> — requests of the IDE's HTTP client (PhpStorm / VS Code REST Client).
#
# Play « Connexion » of test.http first: it stores the token these requests send.

### The collection (<?= $entity->upper ?>_LIST)
GET {{host}}<?= $path ?><?= "\n" ?>
Authorization: Bearer {{token}}
Accept: application/ld+json

> {%
    client.test("a paged collection", () => client.assert(response.status === 200, "status " + response.status));
%}

### Without a token: refused
GET {{host}}<?= $path ?><?= "\n" ?>
Accept: application/ld+json

> {%
    client.test("401 without a token", () => client.assert(response.status === 401, "status " + response.status));
%}

### An empty body: refused, naming each field
POST {{host}}<?= $path ?><?= "\n" ?>
Authorization: Bearer {{token}}
Content-Type: application/ld+json
Accept: application/ld+json

{}

> {%
    client.test("422 with the violations", () => client.assert(response.status === 422, "status " + response.status));
%}
