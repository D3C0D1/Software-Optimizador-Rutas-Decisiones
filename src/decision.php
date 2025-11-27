<?php
function decision_scores(array $payoffs, ?float $alpha): array {
    $n = count($payoffs); $m = count($payoffs[0]);
    $scores = [
        'maximax' => [],
        'maximin' => [],
        'laplace' => [],
        'hurwicz' => [],
    ];
    for ($i=0;$i<$n;$i++) {
        $row = $payoffs[$i];
        $max = max($row); $min = min($row); $avg = array_sum($row) / $m;
        $scores['maximax'][$i] = $max;
        $scores['maximin'][$i] = $min;
        $scores['laplace'][$i] = $avg;
        $a = $alpha !== null ? $alpha : 0.5;
        $scores['hurwicz'][$i] = $a * $max + (1 - $a) * $min;
    }
    return $scores;
}

function decision_optimal(array $scores, string $criterion): int {
    $arr = $scores[$criterion];
    $bestIdx = 0; $bestVal = -INF;
    foreach ($arr as $i=>$v) if ($v > $bestVal) { $bestVal = $v; $bestIdx = (int)$i; }
    return $bestIdx;
}