<?php

declare(strict_types=1);

namespace App\Modules\Pricing\Application\Rules;

/** GET /admin/v1/pricing/rules, the ones that win first. There are few, so all of them at once. */
final class ListRules
{
    public function __construct(
        private readonly RuleAccess $access,
        private readonly DescribeRules $describe,
    ) {}

    /** @return list<RuleView> */
    public function __invoke(): array
    {
        return $this->describe->many($this->access->visible()
            ->orderByRaw("array_position(array['brand', 'category', 'all'], applies_to::text)")
            ->orderByRaw("array_position(array['store', 'city', 'all'], scope_type::text)")
            ->orderBy('name')->orderBy('id')->get());
    }
}
