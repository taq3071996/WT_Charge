<?php

namespace App\Services\Routing;

/** Kết quả Dijkstra: đường tốt nhất từ một đỉnh tới mọi đỉnh đi tới được. */
class ShortestPaths
{
    /**
     * @param  array<string, float>  $km
     * @param  array<string, float>  $minutes
     * @param  array<string, string>  $previous
     */
    public function __construct(
        private string $source,
        private array $km,
        private array $minutes,
        private array $previous,
    ) {}

    public function reaches(string $node): bool
    {
        return isset($this->km[$node]);
    }

    public function km(string $node): float
    {
        return $this->km[$node];
    }

    public function minutes(string $node): float
    {
        return $this->minutes[$node];
    }

    /** @return list<string> các đỉnh đi qua, gồm cả đầu và cuối; rỗng nếu không có đường */
    public function pathTo(string $node): array
    {
        if (! $this->reaches($node)) {
            return [];
        }

        $path = [$node];
        while ($node !== $this->source) {
            $node = $this->previous[$node];
            $path[] = $node;
        }

        return array_reverse($path);
    }
}
