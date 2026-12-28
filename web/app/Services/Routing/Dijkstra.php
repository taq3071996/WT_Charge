<?php

namespace App\Services\Routing;

use SplPriorityQueue;

class Dijkstra
{
    /** @param  'km'|'minutes'  $weight  đại lượng cần nhỏ nhất */
    public function run(Graph $graph, string $source, string $weight = 'km'): ShortestPaths
    {
        $km = $minutes = $previous = $done = [];

        if ($graph->has($source)) {
            $km[$source] = $minutes[$source] = 0.0;
        }

        $queue = new SplPriorityQueue;
        $queue->insert($source, 0.0);

        while (! $queue->isEmpty()) {
            // Lấy đỉnh gần nhất chưa xét. Đường tới đỉnh này không thể tốt hơn nữa.
            $node = $queue->extract();
            if (isset($done[$node])) {
                continue;
            }
            $done[$node] = true;

            foreach ($graph->edgesFrom($node) as $edge) {
                $to = $edge['to'];
                $new = ['km' => $km[$node] + $edge['km'], 'minutes' => $minutes[$node] + $edge['minutes']];
                $best = ($weight === 'km' ? $km : $minutes)[$to] ?? INF;

                if ($new[$weight] < $best) {
                    $km[$to] = $new['km'];
                    $minutes[$to] = $new['minutes'];
                    $previous[$to] = $node;
                    // SplPriorityQueue lấy số lớn trước, nên đổi dấu để lấy số nhỏ trước.
                    $queue->insert($to, -$new[$weight]);
                }
            }
        }

        return new ShortestPaths($source, $km, $minutes, $previous);
    }
}
