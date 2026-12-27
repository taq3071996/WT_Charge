<?php

namespace App\Services\Routing;

/** Đồ thị đường đi: mỗi cạnh có độ dài (km) và thời gian (phút). */
class Graph
{
    /** @var array<string, list<array{to: string, km: float, minutes: float}>> */
    private array $edges = [];

    /** Thêm cạnh một chiều. */
    public function addEdge(string $from, string $to, float $km, float $minutes): void
    {
        // Dijkstra chỉ đúng khi mọi cạnh không âm.
        if ($km < 0 || $minutes < 0) {
            throw new \InvalidArgumentException("Cạnh $from - $to có giá trị âm.");
        }

        $this->edges[$from][] = ['to' => $to, 'km' => $km, 'minutes' => $minutes];
        $this->edges[$to] ??= [];
    }

    /** Thêm đoạn đường đi được hai chiều. */
    public function addRoad(string $a, string $b, float $km, float $minutes): void
    {
        $this->addEdge($a, $b, $km, $minutes);
        $this->addEdge($b, $a, $km, $minutes);
    }

    public function has(string $node): bool
    {
        return isset($this->edges[$node]);
    }

    /** @return list<array{to: string, km: float, minutes: float}> */
    public function edgesFrom(string $node): array
    {
        return $this->edges[$node] ?? [];
    }
}
