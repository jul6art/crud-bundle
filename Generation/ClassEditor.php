<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

use Jul6Art\CrudBundle\Exception\CrudException;
use PhpParser\Error;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\AttributeGroup;
use PhpParser\Node\Const_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassConst;
use PhpParser\Node\Stmt\Declare_;
use PhpParser\Node\Stmt\GroupUse;
use PhpParser\Node\Stmt\Namespace_;
use PhpParser\Node\Stmt\TraitUse;
use PhpParser\Node\Stmt\Use_;
use PhpParser\Node\UseItem;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\CloningVisitor;
use PhpParser\Parser;
use PhpParser\ParserFactory;
use PhpParser\PrettyPrinter\Standard;
use PhpParser\Token;

/**
 * Adds to a class without rewriting it: a constant, an attribute, a trait, an interface.
 *
 * The class is edited through its syntax tree and printed back with php-parser's
 * format-preserving printer — the technique of MakerBundle's `make:entity` — so every byte the
 * edit does not touch stays as it was: comments, blank lines, alignment.
 *
 * Every method answers what happened, and only {@see self::ADDED} changes the code:
 *
 * - `added`   — the member was missing, it is there now;
 * - `present` — it is there already, exactly as it would have been written;
 * - `differs` — something of that name is there and is not the same: somebody's code, left alone.
 */
final class ClassEditor
{
    public const string ADDED = 'added';
    public const string PRESENT = 'present';
    public const string DIFFERS = 'differs';

    private readonly Parser $parser;

    /** @var list<Stmt> */
    private array $oldStatements;

    /** @var array<Token> */
    private array $oldTokens;

    /** @var array<Node> */
    private array $statements;

    private bool $changed = false;

    public function __construct(private readonly string $code)
    {
        $this->parser = new ParserFactory()->createForNewestSupportedVersion();
        $this->load($code);
    }

    public function code(): string
    {
        if (!$this->changed) {
            return $this->code;
        }

        return new Standard()->printFormatPreserving($this->statements, $this->oldStatements, $this->oldTokens);
    }

    /**
     * @phpstan-impure it edits the class: a second call answers about the first
     */
    public function addConstant(string $name, string $value): string
    {
        $class = $this->class();

        foreach ($class->getConstants() as $constant) {
            foreach ($constant->consts as $const) {
                if ($const->name->toString() === $name) {
                    return $const->value instanceof String_ && $const->value->value === $value ? self::PRESENT : self::DIFFERS;
                }
            }
        }

        $node = new ClassConst(
            [new Const_($name, new String_($value))],
            Modifiers::PUBLIC,
            [],
            [],
            new Identifier('string'),
        );

        // After the last constant, or first in the class: constants read together.
        $position = 0;
        foreach ($class->stmts as $index => $statement) {
            if ($statement instanceof ClassConst) {
                $position = $index + 1;
            }
        }

        array_splice($class->stmts, $position, 0, [$node]);
        $this->changed = true;

        return self::ADDED;
    }

    /**
     * Adds the attributes written in `$code` (one or more `#[...]` lines, after the `use` lines they
     * need) to the class.
     *
     * An attribute the class already carries with the same arguments is present. One it carries
     * with other arguments differs — unless the attribute is repeatable, in which case a second
     * one, with other arguments, is exactly what repeating it means.
     *
     * @param list<string> $uses the classes the attribute code names
     *
     * @return array<string, string> the printed attribute => what happened
     *
     * @phpstan-impure
     */
    public function addAttributes(string $code, array $uses): array
    {
        foreach ($uses as $use) {
            $this->addUse($use);
        }

        $class = $this->class();
        $parsed = $this->parser->parse("<?php\n".$code."\nclass __CrudAttributeHolder {}\n") ?? [];

        // The template may open with the `use` lines its attributes need.
        foreach ($parsed as $statement) {
            if ($statement instanceof Use_) {
                foreach ($statement->uses as $use) {
                    $this->addUse($use->name->toString());
                }
            }
        }

        $holder = new NodeFinder()->findFirstInstanceOf($parsed, Class_::class);
        $printer = new Standard();
        $results = [];

        foreach ($holder->attrGroups ?? [] as $group) {
            foreach ($group->attrs as $attribute) {
                $printed = $printer->prettyPrint([new AttributeGroup([$attribute])]);
                $name = $this->resolve($attribute->name);
                $status = self::ADDED;

                foreach ($class->attrGroups as $existingGroup) {
                    foreach ($existingGroup->attrs as $existing) {
                        if ($this->resolve($existing->name) !== $name) {
                            continue;
                        }

                        if ($this->normalize($printer->prettyPrint([new AttributeGroup([$existing])])) === $this->normalize($printed)) {
                            $status = self::PRESENT;
                            break 2;
                        }

                        if (!$this->isRepeatable($name)) {
                            $status = self::DIFFERS;
                        }
                    }
                }

                if (self::ADDED === $status) {
                    $class->attrGroups[] = new AttributeGroup([$attribute]);
                    $this->changed = true;
                }

                $results[$printed] = $status;
            }
        }

        return $results;
    }

    /**
     * @phpstan-impure it edits the class: a second call answers about the first
     */
    public function addTrait(string $trait): string
    {
        $class = $this->class();
        $short = $this->addUse($trait);

        foreach ($class->getTraitUses() as $traitUse) {
            foreach ($traitUse->traits as $name) {
                if ($this->resolve($name) === ltrim($trait, '\\')) {
                    return self::PRESENT;
                }
            }
        }

        array_unshift($class->stmts, new TraitUse([new Name($short)]));
        $this->changed = true;

        return self::ADDED;
    }

    /**
     * @phpstan-impure it edits the class: a second call answers about the first
     */
    public function addInterface(string $interface): string
    {
        $class = $this->class();

        foreach ($class->implements as $name) {
            if ($this->resolve($name) === ltrim($interface, '\\')) {
                return self::PRESENT;
            }
        }

        $class->implements[] = new Name($this->addUse($interface));
        $this->changed = true;

        return self::ADDED;
    }

    /**
     * Imports a class when the file does not already, and answers the name to write it with.
     */
    public function addUse(string $class): string
    {
        $class = ltrim($class, '\\');
        $short = substr($class, (int) strrpos('\\'.$class, '\\'));
        $namespace = $this->namespace();

        foreach ($this->uses() as $alias => $imported) {
            if ($imported === $class) {
                return $alias;
            }

            if (strtolower($alias) === strtolower($short)) {
                // Another class owns that short name in this file: write this one in full.
                return '\\'.$class;
            }
        }

        if ($namespace instanceof Namespace_ && $namespace->name?->toString() === substr($class, 0, max(0, \strlen($class) - \strlen($short) - 1))) {
            return $short;
        }

        $use = new Use_([new UseItem(new Name($class))]);
        $statements = &$this->container();
        $position = 0;
        foreach ($statements as $index => $statement) {
            if ($statement instanceof Use_ || $statement instanceof GroupUse || $statement instanceof Declare_) {
                $position = $index + 1;
            }
        }

        array_splice($statements, $position, 0, [$use]);
        $this->changed = true;

        return $short;
    }

    private function load(string $code): void
    {
        try {
            $this->oldStatements = array_values($this->parser->parse($code) ?? []);
        } catch (Error $error) {
            throw new CrudException('The class cannot be read: '.$error->getMessage(), 0, $error);
        }

        $this->oldTokens = $this->parser->getTokens();
        $traverser = new NodeTraverser(new CloningVisitor());
        $this->statements = $traverser->traverse($this->oldStatements);
    }

    private function class(): Class_
    {
        $class = new NodeFinder()->findFirstInstanceOf($this->statements, Class_::class);

        return $class ?? throw new CrudException('The file declares no class.');
    }

    private function namespace(): ?Namespace_
    {
        return new NodeFinder()->findFirstInstanceOf($this->statements, Namespace_::class);
    }

    /**
     * @return array<Node>
     */
    private function &container(): array
    {
        $namespace = $this->namespace();

        if ($namespace instanceof Namespace_) {
            return $namespace->stmts;
        }

        return $this->statements;
    }

    /**
     * @return array<string, string> alias => imported class
     */
    private function uses(): array
    {
        $uses = [];
        foreach ($this->container() as $statement) {
            if ($statement instanceof Use_ && Use_::TYPE_NORMAL === $statement->type) {
                foreach ($statement->uses as $use) {
                    $uses[$use->getAlias()->toString()] = $use->name->toString();
                }
            }
        }

        return $uses;
    }

    private function resolve(Name $name): string
    {
        if ($name->isFullyQualified()) {
            return $name->toString();
        }

        $first = $name->getFirst();
        $uses = $this->uses();

        if (isset($uses[$first])) {
            $rest = $name->slice(1);

            return $uses[$first].(null === $rest ? '' : '\\'.$rest->toString());
        }

        $namespace = $this->namespace()?->name?->toString();

        return null === $namespace ? $name->toString() : $namespace.'\\'.$name->toString();
    }

    private function isRepeatable(string $attribute): bool
    {
        if (!class_exists($attribute)) {
            return false;
        }

        foreach (new \ReflectionClass($attribute)->getAttributes(\Attribute::class) as $declaration) {
            $flags = $declaration->getArguments()[0] ?? \Attribute::TARGET_ALL;

            return \is_int($flags) && 0 !== ($flags & \Attribute::IS_REPEATABLE);
        }

        return false;
    }

    private function normalize(string $code): string
    {
        return (string) preg_replace('/\s+/', '', $code);
    }
}
