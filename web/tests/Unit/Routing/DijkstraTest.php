<?php

namespace Tests\Unit\Routing;

use App\Services\Routing\Dijkstra;
use App\Services\Routing\Graph;
use PHPUnit\Framework\TestCase;

class DijkstraTest extends TestCase
{
    /**
     * Đồ thị mẫu 6 đỉnh, tính tay:
     * A-B 4, A-C 2, B-C 1, B-D 5, C-D 8, D-E 2, C-E 10, E-F 3.
     * A→F ngắn nhất: A-C-B-D-E-F = 2+1+5+2+3 = 13 km.
     */
    private function sample(): Graph
    {
        $graph = new Graph;
        foreach ([['A', 'B', 4], ['A', 'C', 2], ['B', 'C', 1], ['B', 'D', 5], ['C', 'D', 8], ['D', 'E', 2], ['C', 'E', 10], ['E', 'F', 3]] as [$a, $b, $km]) {
            $graph->addRoad($a, $b, $km, $km);
        }

        return $graph;
    }

    public function test_matches_hand_calculated_distances(): void
    {
        $paths = (new Dijkstra)->run($this->sample(), 'A');

        foreach (['A' => 0, 'B' => 3, 'C' => 2, 'D' => 8, 'E' => 10, 'F' => 13] as $node => $km) {
            $this->assertEqualsWithDelta($km, $paths->km($node), 1e-9, $node);
        }
        $this->assertSame(['A', 'C', 'B', 'D', 'E', 'F'], $paths->pathTo('F'));
    }

    public function test_can_minimise_time_instead_of_distance(): void
    {
        $graph = new Graph;
        $graph->addRoad('A', 'B', 10, 30);
        $graph->addRoad('A', 'C', 8, 8);
        $graph->addRoad('C', 'B', 8, 8);

        $this->assertSame(['A', 'B'], (new Dijkstra)->run($graph, 'A', 'km')->pathTo('B'));
        $this->assertSame(['A', 'C', 'B'], (new Dijkstra)->run($graph, 'A', 'minutes')->pathTo('B'));
    }

    public function test_reports_no_path(): void
    {
        $graph = $this->sample();
        $graph->addRoad('X', 'Y', 1, 1);

        $paths = (new Dijkstra)->run($graph, 'A');

        $this->assertFalse($paths->reaches('X'));
        $this->assertSame([], $paths->pathTo('X'));
        $this->assertFalse((new Dijkstra)->run($graph, 'missing')->reaches('missing'));
    }

    public function test_rejects_negative_edges(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new Graph)->addRoad('A', 'B', -1, 1);
    }
}
