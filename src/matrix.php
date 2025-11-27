<?php
function collect_matrix_from_post(string $name, int $rows, int $cols): array {
    $out = [];
    $src = $_POST[$name] ?? [];
    for ($i=0;$i<$rows;$i++) {
        $row = [];
        for ($j=0;$j<$cols;$j++) {
            $row[] = isset($src[$i][$j]) ? (float)$src[$i][$j] : 0.0;
        }
        $out[] = $row;
    }
    return $out;
}

function add_matrices(array $A, ?array $B): array {
    if ($B === null) throw new Exception('Falta matriz B');
    $n = count($A); $m = count($A[0]);
    $C = [];
    for ($i=0;$i<$n;$i++) {
        $row = [];
        for ($j=0;$j<$m;$j++) $row[] = ($A[$i][$j] ?? 0) + ($B[$i][$j] ?? 0);
        $C[] = $row;
    }
    return $C;
}

function multiply_matrices(array $A, ?array $B): array {
    if ($B === null) throw new Exception('Falta matriz B');
    $n = count($A); $m = count($A[0]);
    $p = count($B[0]);
    $C = [];
    for ($i=0;$i<$n;$i++) {
        $row = [];
        for ($k=0;$k<$p;$k++) {
            $sum = 0.0;
            for ($j=0;$j<$m;$j++) $sum += ($A[$i][$j] ?? 0) * ($B[$j][$k] ?? 0);
            $row[] = $sum;
        }
        $C[] = $row;
    }
    return $C;
}

function transpose(array $A): array {
    $n = count($A); $m = count($A[0]);
    $T = [];
    for ($i=0;$i<$m;$i++) {
        $row = [];
        for ($j=0;$j<$n;$j++) $row[] = $A[$j][$i] ?? 0;
        $T[] = $row;
    }
    return $T;
}

function determinant(array $A): float {
    $n = count($A);
    if ($n !== count($A[0])) throw new Exception('La matriz debe ser cuadrada');
    $M = $A;
    $det = 1.0;
    for ($i=0;$i<$n;$i++) {
        $pivot = $M[$i][$i];
        $pivotRow = $i;
        for ($r=$i;$r<$n;$r++) if (abs($M[$r][$i]) > abs($pivot)) { $pivot = $M[$r][$i]; $pivotRow = $r; }
        if (abs($pivot) < 1e-12) return 0.0;
        if ($pivotRow !== $i) { $tmp = $M[$i]; $M[$i] = $M[$pivotRow]; $M[$pivotRow] = $tmp; $det *= -1; }
        $det *= $M[$i][$i];
        $p = $M[$i][$i];
        for ($j=$i;$j<$n;$j++) $M[$i][$j] /= $p;
        for ($r=$i+1;$r<$n;$r++) {
            $f = $M[$r][$i];
            for ($j=$i;$j<$n;$j++) $M[$r][$j] -= $f * $M[$i][$j];
        }
    }
    return $det;
}