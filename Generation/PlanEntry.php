<?php

declare(strict_types=1);

namespace Jul6Art\CrudBundle\Generation;

/**
 * One line of the plan the command shows before writing.
 */
final readonly class PlanEntry
{
    /** A new file. */
    public const string CREATE = 'create';

    /** A file that exists: kept as it is. */
    public const string SKIP = 'skip';

    /** Something added to a file that exists. */
    public const string ADD = 'add';

    /** What an addition would add is there already. */
    public const string PRESENT = 'present';

    /** Something of that name is there and differs: left alone, the addition shown to align by hand. */
    public const string ALIGN = 'align';

    /** Code to paste, shown at the end. */
    public const string SNIPPET = 'snippet';

    /** Something the person should know: a missing constraint, a missing package, a brick left out. */
    public const string SIGNAL = 'signal';

    public const array LABELS = [
        self::CREATE => 'created',
        self::SKIP => 'skipped',
        self::ADD => 'added',
        self::PRESENT => 'present',
        self::ALIGN => 'to align',
        self::SNIPPET => 'snippet',
        self::SIGNAL => 'signal',
    ];

    /**
     * @param string      $path    the file, relative to the project; for a signal, what it is about
     * @param string|null $content for create and add, the whole new file; for align and snippet,
     *                             the code to paste
     */
    public function __construct(
        public string $status,
        public string $path,
        public ?string $brick = null,
        public ?string $content = null,
        public ?string $detail = null,
    ) {
    }

    public function writes(): bool
    {
        return \in_array($this->status, [self::CREATE, self::ADD], true);
    }

    public function label(): string
    {
        return self::LABELS[$this->status];
    }
}
