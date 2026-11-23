<?php

namespace App\Reports;

/**
 * The data a report hands to the shared PDF layout.
 *
 * Reports never touch HTML or Tcpdf; they just describe their content:
 *
 *   ReportDocument::make('Demo Report')
 *       ->keyValue('User', ['Name' => 'Tom'])
 *       ->list('Roles', ['admin', 'staff'])
 *       ->table('Permissions', [['Permission', 65], ['Granted', 35]], $rows);
 */
final class ReportDocument
{
    /** @var list<array<string, mixed>> */
    private array $sections = [];

    public function __construct(
        public readonly string $title,
        public readonly ?string $subtitle = null,
    ) {}

    public static function make(string $title, ?string $subtitle = null): self
    {
        return new self($title, $subtitle);
    }

    /**
     * Label/value pairs, e.g. user details.
     *
     * @param  array<string, scalar|null>  $pairs
     */
    public function keyValue(string $heading, array $pairs): self
    {
        return $this->add('key_value', $heading, ['pairs' => $pairs]);
    }

    /**
     * A bulleted list.
     *
     * @param  iterable<scalar>  $items
     */
    public function list(string $heading, iterable $items): self
    {
        return $this->add('list', $heading, ['items' => collect($items)->all()]);
    }

    /**
     * A striped table.
     *
     * @param  list<array{0: string, 1: int}>  $columns  [label, width %] - widths should total 100
     * @param  iterable<array<int|string, scalar|null>>  $rows
     */
    public function table(string $heading, array $columns, iterable $rows, string $empty = 'No data.'): self
    {
        return $this->add('table', $heading, [
            'columns' => $columns,
            'rows' => collect($rows)->map(fn ($row) => array_values((array) $row))->all(),
            'empty' => $empty,
        ]);
    }

    /**
     * A plain paragraph of text.
     */
    public function text(string $heading, string $body): self
    {
        return $this->add('text', $heading, ['body' => $body]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function sections(): array
    {
        return $this->sections;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function add(string $type, string $heading, array $data): self
    {
        $this->sections[] = ['type' => $type, 'heading' => $heading] + $data;

        return $this;
    }
}
