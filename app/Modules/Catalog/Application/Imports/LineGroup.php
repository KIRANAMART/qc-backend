<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Imports;

/** Lines of a file that belong to one product. */
final class LineGroup
{
    /** @var list<array{line: int, cells: array<string, string>}> */
    public array $rows = [];

    /** @var list<LineProblem> */
    public array $problems = [];

    public string $name = '';

    public function __construct(public readonly ?string $productId) {}

    /** @param  array{line: int, cells: array<string, string>}  $row */
    public function add(array $row): void
    {
        $this->rows[] = $row;
        if ($this->name === '') {
            $this->name = $row['cells']['name'] ?? '';
        }
    }

    /** @param  array{line: int, cells: array<string, string>}  $row */
    public function problem(array $row, string $column, string $message): void
    {
        $this->problems[] = new LineProblem($row['line'], $column, $row['cells'][$column] ?? '', $message);
    }
}
