<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Exception;

/**
 * A refusal the person can act on: an unknown entity, a preset that does not resolve, a template
 * that renders invalid code. The message says what and where; the command prints it and stops
 * before writing anything.
 */
final class CrudException extends \RuntimeException
{
}
