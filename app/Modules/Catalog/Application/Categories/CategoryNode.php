<?php

declare(strict_types=1);

namespace App\Modules\Catalog\Application\Categories;

/** A category as customers see it. */
final readonly class CategoryNode
{
    /** @param  list<self>  $children */
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public array $children = [],
    ) {}

    /** @return array{id: string, name: string, slug: string, children: list<mixed>} plain values for the cache */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'slug' => $this->slug,
            'children' => array_map(fn (self $child): array => $child->toArray(), $this->children),
        ];
    }

    /** @param  array{id: string, name: string, slug: string, children: list<mixed>}  $node */
    public static function fromArray(array $node): self
    {
        /** @var list<array{id: string, name: string, slug: string, children: list<mixed>}> $children */
        $children = $node['children'];

        return new self($node['id'], $node['name'], $node['slug'], array_map(self::fromArray(...), $children));
    }
}
