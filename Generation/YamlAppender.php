<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;
use Symfony\Component\Yaml\Yaml;

/**
 * Adds a top-level key to a YAML file by appending text, never by dumping the file again.
 *
 * Dumping would lose every comment and reorder what a person laid out. Appending a block under a key
 * the file does not have yet is the one edit that keeps the rest byte for byte; a key the file has
 * already is compared, not touched.
 */
final class YamlAppender
{
    /**
     * @param string|null $existing the file's content, null when it does not exist
     * @param string      $block    the rendered YAML; its top-level keys are what is added
     *
     * @return array{0: string, 1: string} the status ({@see ClassEditor::ADDED}, `PRESENT` or
     *                                     `DIFFERS`) and the content to write
     */
    public function append(?string $existing, string $block): array
    {
        $added = Yaml::parse($block);
        if (!\is_array($added) || [] === $added) {
            throw new CrudException('A YAML block to append must be a map with at least one key.');
        }

        if (null === $existing || '' === trim($existing)) {
            return [ClassEditor::ADDED, rtrim($block)."\n"];
        }

        $current = Yaml::parse($existing);
        $current = \is_array($current) ? $current : [];
        $present = array_intersect_key($added, $current);

        if ([] === $present) {
            return [ClassEditor::ADDED, rtrim($existing)."\n\n".rtrim($block)."\n"];
        }

        foreach ($present as $key => $value) {
            if (\count($present) !== \count($added) || $current[$key] != $value) {
                return [ClassEditor::DIFFERS, $existing];
            }
        }

        return [ClassEditor::PRESENT, $existing];
    }
}
