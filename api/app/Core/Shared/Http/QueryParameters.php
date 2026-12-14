<?php

declare(strict_types=1);

namespace App\Core\Shared\Http;

use Illuminate\Http\Request;

/**
 * Standardized list endpoint parameters: pagination, search, sorting and
 * arbitrary whitelisted filters, parsed once and passed to query services.
 */
final readonly class QueryParameters
{
    public const int MAX_PER_PAGE = 100;

    public function __construct(
        public int $page,
        public int $perPage,
        public ?string $search,
        public string $sort,
        public string $direction,
        public array $filters,
    ) {}

    /**
     * @param  array<int, string>  $filterKeys  whitelisted filter parameter names
     */
    public static function fromRequest(Request $request, string $defaultSort, array $filterKeys = [], string $defaultDirection = 'desc'): self
    {
        $filters = [];
        foreach ($filterKeys as $key) {
            if ($request->filled($key)) {
                $filters[$key] = $request->string($key)->toString();
            }
        }

        $direction = strtolower($request->string('direction', $defaultDirection)->toString());

        return new self(
            page: max(1, (int) $request->query('page', '1')),
            perPage: min(self::MAX_PER_PAGE, max(1, (int) $request->query('per_page', '15'))),
            search: $request->filled('search') ? $request->string('search')->toString() : null,
            sort: (string) $request->query('sort', $defaultSort),
            direction: $direction === 'asc' ? 'asc' : 'desc',
            filters: $filters,
        );
    }

    public function filter(string $key, ?string $default = null): ?string
    {
        return $this->filters[$key] ?? $default;
    }

    public function hasFilter(string $key): bool
    {
        return isset($this->filters[$key]);
    }
}
