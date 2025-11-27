<?php
function transport_balance(array $supply, array $demand, array $costs): array {
    $sumS = array_sum($supply);
    $sumD = array_sum($demand);
    if ($sumS === $sumD) return [$supply, $demand, $costs, null];
    if ($sumS > $sumD) {
        $demand[] = $sumS - $sumD;
        foreach ($costs as &$row) { $row[] = 0.0; }
        return [$supply, $demand, $costs, ['type'=>'demand','value'=>$sumS-$sumD]];
    } else {
        $supply[] = $sumD - $sumS;
        $m = count($costs[0]);
        $dummy = array_fill(0, $m, 0.0);
        $costs[] = $dummy;
        return [$supply, $demand, $costs, ['type'=>'supply','value'=>$sumD-$sumS]];
    }
}

function transport_total_cost(array $allocation, array $costs): float {
    $n = count($allocation); $m = count($allocation[0]);
    $total = 0.0;
    for ($i=0;$i<$n;$i++) for ($j=0;$j<$m;$j++) $total += ($allocation[$i][$j] ?? 0) * ($costs[$i][$j] ?? 0);
    return $total;
}

function nw_corner(array $supply, array $demand, array $costs): array {
    $steps = [];
    [$S,$D,$C,$dummy] = transport_balance($supply,$demand,$costs);
    $n = count($S); $m = count($D);
    $alloc = array_fill(0,$n,array_fill(0,$m,0.0));
    $i=0; $j=0; $remainingS=$S; $remainingD=$D;
    while ($i<$n && $j<$m) {
        $x = min($remainingS[$i], $remainingD[$j]);
        $alloc[$i][$j] = $x;
        $steps[] = ['cell'=>[$i,$j],'alloc'=>$x,'cost'=>$C[$i][$j]];
        $remainingS[$i] -= $x; $remainingD[$j] -= $x;
        if ($remainingS[$i] == 0) $i++; else $j++;
    }
    $total = transport_total_cost($alloc,$C);
    return ['allocation'=>$alloc,'total_cost'=>$total,'steps'=>$steps,'balanced_dummy'=>$dummy];
}

function least_cost(array $supply, array $demand, array $costs): array {
    $steps = [];
    [$S,$D,$C,$dummy] = transport_balance($supply,$demand,$costs);
    $n = count($S); $m = count($D);
    $alloc = array_fill(0,$n,array_fill(0,$m,0.0));
    $remainingS=$S; $remainingD=$D; $active = array_fill(0,$n,array_fill(0,$m,true));
    while (array_sum($remainingS) > 0 && array_sum($remainingD) > 0) {
        $minCost = INF; $minCell = null;
        for ($i=0;$i<$n;$i++) {
            if ($remainingS[$i]==0) continue;
            for ($j=0;$j<$m;$j++) {
                if (!$active[$i][$j] || $remainingD[$j]==0) continue;
                if ($C[$i][$j] < $minCost) { $minCost = $C[$i][$j]; $minCell = [$i,$j]; }
            }
        }
        if (!$minCell) break;
        [$i,$j] = $minCell;
        $x = min($remainingS[$i], $remainingD[$j]);
        $alloc[$i][$j] += $x;
        $steps[] = ['cell'=>[$i,$j],'alloc'=>$x,'cost'=>$C[$i][$j]];
        $remainingS[$i] -= $x; $remainingD[$j] -= $x;
        if ($remainingS[$i]==0) for ($jj=0;$jj<$m;$jj++) $active[$i][$jj]=false;
        if ($remainingD[$j]==0) for ($ii=0;$ii<$n;$ii++) $active[$ii][$j]=false;
    }
    $total = transport_total_cost($alloc,$C);
    return ['allocation'=>$alloc,'total_cost'=>$total,'steps'=>$steps,'balanced_dummy'=>$dummy];
}

function vogel(array $supply, array $demand, array $costs): array {
    $steps = [];
    [$S,$D,$C,$dummy] = transport_balance($supply,$demand,$costs);
    $n = count($S); $m = count($D);
    $alloc = array_fill(0,$n,array_fill(0,$m,0.0));
    $remainingS=$S; $remainingD=$D; $activeR=array_fill(0,$n,true); $activeC=array_fill(0,$m,true);
    while (array_sum($remainingS) > 0 && array_sum($remainingD) > 0) {
        $rowPen = array_fill(0,$n, -INF);
        $colPen = array_fill(0,$m, -INF);
        for ($i=0;$i<$n;$i++) if ($activeR[$i] && $remainingS[$i]>0) {
            $vals = [];
            for ($j=0;$j<$m;$j++) if ($activeC[$j] && $remainingD[$j]>0) $vals[] = $C[$i][$j];
            sort($vals);
            $rowPen[$i] = count($vals)>=2 ? ($vals[1] - $vals[0]) : 0;
        }
        for ($j=0;$j<$m;$j++) if ($activeC[$j] && $remainingD[$j]>0) {
            $vals = [];
            for ($i=0;$i<$n;$i++) if ($activeR[$i] && $remainingS[$i]>0) $vals[] = $C[$i][$j];
            sort($vals);
            $colPen[$j] = count($vals)>=2 ? ($vals[1] - $vals[0]) : 0;
        }
        $maxPen = -INF; $choice = ['type'=>null,'index'=>null];
        for ($i=0;$i<$n;$i++) if ($rowPen[$i]>$maxPen) { $maxPen=$rowPen[$i]; $choice=['type'=>'row','index'=>$i]; }
        for ($j=0;$j<$m;$j++) if ($colPen[$j]>$maxPen) { $maxPen=$colPen[$j]; $choice=['type'=>'col','index'=>$j]; }
        if ($choice['type']===null) break;
        if ($choice['type']==='row') {
            $i = $choice['index'];
            $bestJ = null; $bestC = INF;
            for ($j=0;$j<$m;$j++) if ($activeC[$j] && $remainingD[$j]>0) {
                if ($C[$i][$j] < $bestC) { $bestC = $C[$i][$j]; $bestJ = $j; }
            }
            $j = $bestJ;
        } else {
            $j = $choice['index'];
            $bestI = null; $bestC = INF;
            for ($i=0;$i<$n;$i++) if ($activeR[$i] && $remainingS[$i]>0) {
                if ($C[$i][$j] < $bestC) { $bestC = $C[$i][$j]; $bestI = $i; }
            }
            $i = $bestI;
        }
        if ($i===null || $j===null) break;
        $x = min($remainingS[$i], $remainingD[$j]);
        $alloc[$i][$j] += $x;
        $steps[] = ['cell'=>[$i,$j],'alloc'=>$x,'cost'=>$C[$i][$j],'penalty'=>$maxPen,'choice'=>$choice];
        $remainingS[$i] -= $x; $remainingD[$j] -= $x;
        if ($remainingS[$i]==0) $activeR[$i]=false;
        if ($remainingD[$j]==0) $activeC[$j]=false;
    }
    $total = transport_total_cost($alloc,$C);
    return ['allocation'=>$alloc,'total_cost'=>$total,'steps'=>$steps,'balanced_dummy'=>$dummy];
}