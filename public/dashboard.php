<?php
session_start();
if (!isset($_SESSION['user'])) {
    header('Location: /index.php');
    exit;
}
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/transport.php';
require_once __DIR__ . '/../src/decision.php';

$pdo = db_connect_and_init();
$section = $_GET['section'] ?? 'home';
$method = $_GET['method'] ?? 'noroeste';
$criterion = $_GET['criterion'] ?? 'hurwicz';
$view = $_GET['view'] ?? 'matrix';
$message = '';
$editing = isset($_GET['edit_id']) ? (int)$_GET['edit_id'] : null;
$leftData = null;
$examples = [
    'e1' => [
        'name'=>'Analogía: Bogotá — 3 bodegas × 3 destinos (COP)',
        'currency'=>'COP',
        'synopsis'=>'Entregas desde 3 bodegas hacia 3 barrios con precios locales en COP.',
        'supply'=>[15,25,20],
        'demand'=>[20,15,25],
        'costs'=>[[25000,3500,4200],[18000,22000,19500],[2800,5000,24000]]
    ],
    'e2' => [
        'name'=>'Analogía: Costa Oeste — 2 bodegas × 4 destinos (USD)',
        'currency'=>'USD',
        'synopsis'=>'Traslado desde 2 almacenes a 4 tiendas con tarifas en USD.',
        'supply'=>[80,60],
        'demand'=>[50,30,40,20],
        'costs'=>[[12,8,15,10],[9,14,11,7]]
    ],
    'e3' => [
        'name'=>'Analogía: CDMX — 4 bodegas × 3 destinos (MXN)',
        'currency'=>'MXN',
        'synopsis'=>'Reparto desde 4 bodegas hacia 3 zonas con costos en MXN.',
        'supply'=>[40,35,30,25],
        'demand'=>[50,45,35],
        'costs'=>[[120,85,140],[95,110,90],[130,75,160],[100,105,98]]
    ],
    'e4' => [
        'name'=>'Analogía: Europa — 3 bodegas × 2 destinos (EUR)',
        'currency'=>'EUR',
        'synopsis'=>'Envíos desde 3 bodegas a 2 ciudades con precios en EUR.',
        'supply'=>[20,30,25],
        'demand'=>[35,40],
        'costs'=>[[6.5,4.2],[5.8,6.1],[4.9,5.3]]
    ],
    'e6' => [
        'name'=>'Analogía: Región Andina — 3 bodegas × 3 destinos (COP)',
        'currency'=>'COP',
        'synopsis'=>'Despacho regional 3×3 con ajuste automático de oferta y demanda en COP.',
        'supply'=>[50,25,35],
        'demand'=>[40,30,50],
        'costs'=>[[9000,4000,7000],[6000,8000,5000],[3000,10000,2000]]
    ],
    'e7' => [
        'name'=>'Analogía: Hub Nacional — 4 bodegas × 3 destinos (USD)',
        'currency'=>'USD',
        'synopsis'=>'Red de 4 orígenes a 3 destinos con tarifas en USD.',
        'supply'=>[30,25,35,20],
        'demand'=>[40,40,30],
        'costs'=>[[6,8,5],[7,3,9],[4,10,2],[5,6,7]]
    ],
];
$decExamples = [
    'd1' => ['name'=>'Escenarios equilibrados','payoffs'=>[[10,20,5],[15,12,8],[5,25,0]]],
    'd2' => ['name'=>'Resultados variados','payoffs'=>[[30,10,15],[5,20,25],[18,22,12],[16,14,28]]],
    'd3' => ['name'=>'Enfoque optimista','payoffs'=>[[12,18,22,10],[8,15,20,9],[25,10,5,12]]],
    'd4' => ['name'=>'Enfoque conservador','payoffs'=>[[5,7,6],[4,9,5],[6,6,6]]],
    'd5' => ['name'=>'Muchas opciones','payoffs'=>[[10,8,12],[7,9,11],[13,6,10],[9,10,8],[12,7,9]]],
    'd6' => ['name'=>'Caso simple','payoffs'=>[[10,5,15,8],[12,9,7,11]]],
    'd7' => ['name'=>'Mixto','payoffs'=>[[8,12,16,4],[10,14,6,18],[7,9,11,13],[15,5,20,8]]],
    'dcop' => ['name'=>'Proyectos en COP','payoffs'=>[[1200000000,800000000,350000000],[900000000,700000000,500000000],[1000000000,780000000,150000000]]],
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($section === 'transport') {
        if (isset($_POST['clear_transport'])) { db_transport_clear_all($pdo); $message='Se eliminaron los datos de transporte'; }
        if (isset($_POST['load_example'])) {
            $method = 'noroeste';
            $supply = [40,50,30];
            $demand = [30,50,40];
            $costs = [ [7,4,10], [9,6,14], [8,11,5] ];
            try {
                $resNW = nw_corner($supply,$demand,$costs);
                $resLC = least_cost($supply,$demand,$costs);
                $resVG = vogel($supply,$demand,$costs);
                db_transport_insert($pdo, 'noroeste', $supply, $demand, $costs, $resNW['allocation'], $resNW['steps'], $resNW['total_cost']);
                db_transport_insert($pdo, 'costo_minimo', $supply, $demand, $costs, $resLC['allocation'], $resLC['steps'], $resLC['total_cost']);
                db_transport_insert($pdo, 'vogel', $supply, $demand, $costs, $resVG['allocation'], $resVG['steps'], $resVG['total_cost']);
                $message = 'Ejemplo cargado y resuelto: se guardaron ambos métodos';
                $leftData = ['type'=>'transport','comparison3'=>['nw'=>$resNW,'lc'=>$resLC,'vg'=>$resVG,'supply'=>$supply,'demand'=>$demand,'costs'=>$costs]];
            } catch (Exception $e) { $message = 'Error: '.$e->getMessage(); }
        } elseif (isset($_POST['validate_all'])) {
            $n = max(1, (int)($_POST['n'] ?? 3));
            $m = max(1, (int)($_POST['m'] ?? 3));
            $supply = []; for ($i=0;$i<$n;$i++) $supply[$i] = isset($_POST['supply'][$i]) ? (float)$_POST['supply'][$i] : 0.0;
            $demand = []; for ($j=0;$j<$m;$j++) $demand[$j] = isset($_POST['demand'][$j]) ? (float)$_POST['demand'][$j] : 0.0;
            $costs = []; for ($i=0;$i<$n;$i++) { $row=[]; for ($j=0;$j<$m;$j++) $row[$j] = isset($_POST['costs'][$i][$j]) ? (float)$_POST['costs'][$i][$j] : 0.0; $costs[]=$row; }
            try {
                $resNW = nw_corner($supply,$demand,$costs);
                $resLC = least_cost($supply,$demand,$costs);
                $resVG = vogel($supply,$demand,$costs);
                $leftData = ['type'=>'transport','comparison3'=>['nw'=>$resNW,'lc'=>$resLC,'vg'=>$resVG,'supply'=>$supply,'demand'=>$demand,'costs'=>$costs]];
                $prefillSupply = $supply; $prefillDemand = $demand; $prefillCosts = $costs;
                $message = 'Validación: se calcularon los tres métodos con la entrada actual';
            } catch (Exception $e) { $message = 'Error: '.$e->getMessage(); }
        } else {
            $n = max(1, (int)($_POST['n'] ?? 3));
            $m = max(1, (int)($_POST['m'] ?? 3));
            $supply = [];
            $demand = [];
            for ($i=0;$i<$n;$i++) $supply[$i] = isset($_POST['supply'][$i]) ? (float)$_POST['supply'][$i] : 0.0;
            for ($j=0;$j<$m;$j++) $demand[$j] = isset($_POST['demand'][$j]) ? (float)$_POST['demand'][$j] : 0.0;
            $costs = [];
            for ($i=0;$i<$n;$i++) { $row=[]; for ($j=0;$j<$m;$j++) $row[$j] = isset($_POST['costs'][$i][$j]) ? (float)$_POST['costs'][$i][$j] : 0.0; $costs[]=$row; }
            try {
                if ($editing) {
                    if ($editOp) {
                        $mth = $editOp['method'];
                        $res = ($mth==='noroeste') ? nw_corner($supply,$demand,$costs) : (($mth==='costo_minimo') ? least_cost($supply,$demand,$costs) : vogel($supply,$demand,$costs));
                        db_transport_update($pdo, $editing, $mth, $supply, $demand, $costs, $res['allocation'], $res['steps'], $res['total_cost']);
                        $message = 'Transporte actualizado';
                        $leftData = ['type'=>'transport','comparison3'=>['nw'=>nw_corner($supply,$demand,$costs),'lc'=>least_cost($supply,$demand,$costs),'vg'=>vogel($supply,$demand,$costs),'supply'=>$supply,'demand'=>$demand,'costs'=>$costs]];
                        $editing = null;
                    } else {
                        $message = 'Edición no disponible';
                    }
                } else {
                    $resNW = nw_corner($supply,$demand,$costs);
                    $resLC = least_cost($supply,$demand,$costs);
                    $resVG = vogel($supply,$demand,$costs);
                    db_transport_insert($pdo, 'noroeste', $supply, $demand, $costs, $resNW['allocation'], $resNW['steps'], $resNW['total_cost']);
                    db_transport_insert($pdo, 'costo_minimo', $supply, $demand, $costs, $resLC['allocation'], $resLC['steps'], $resLC['total_cost']);
                    db_transport_insert($pdo, 'vogel', $supply, $demand, $costs, $resVG['allocation'], $resVG['steps'], $resVG['total_cost']);
                    $message = 'Transporte guardado (comparación de métodos)';
                    $leftData = ['type'=>'transport','comparison3'=>['nw'=>$resNW,'lc'=>$resLC,'vg'=>$resVG,'supply'=>$supply,'demand'=>$demand,'costs'=>$costs]];
                }
                $prefillSupply = $supply; $prefillDemand = $demand; $prefillCosts = $costs;
            } catch (Exception $e) { $message = 'Error: '.$e->getMessage(); }
        }
    } elseif ($section === 'decisions') {
        if (isset($_POST['clear_decisions'])) { db_decision_clear_all($pdo); $message='Se eliminaron los datos de decisiones'; }
        $criterion = $_POST['criterion'] ?? $criterion;
        $a = max(1, (int)($_POST['a'] ?? 3));
        $s = max(1, (int)($_POST['s'] ?? 3));
        $alpha = isset($_POST['alpha']) ? (float)$_POST['alpha'] : null;
        $payoffs = [];
        for ($i=0;$i<$a;$i++) { $row=[]; for ($j=0;$j<$s;$j++) $row[$j] = isset($_POST['payoffs'][$i][$j]) ? (float)$_POST['payoffs'][$i][$j] : 0.0; $payoffs[]=$row; }
        $scores = decision_scores($payoffs, $alpha);
        $optimal = decision_optimal($scores, $criterion);
        if ($editing) {
            db_decision_update($pdo, $editing, $criterion, $payoffs, $alpha, $scores, $optimal);
            $message = 'Decisión actualizada';
            $editing = null;
        } else {
            db_decision_insert($pdo, $criterion, $payoffs, $alpha, $scores, $optimal);
            $message = 'Decisión guardada';
        }
        $leftData = ['type'=>'decisions','payoffs'=>$payoffs,'scores'=>$scores,'optimal'=>$optimal,'criterion'=>$criterion,'alpha'=>$alpha];
        $prefillPayoffs = $payoffs;
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $section === 'transport' && isset($_GET['example']) && isset($examples[$_GET['example']])) {
    $ex = $examples[$_GET['example']];
    $supply = $ex['supply'];
    $demand = $ex['demand'];
    $costs = $ex['costs'];
    $n = count($supply); $m = count($demand);
    $prefillSupply = $supply; $prefillDemand = $demand; $prefillCosts = $costs; $exampleName = $ex['name']; $exampleSyn = $ex['synopsis'] ?? '';$exampleCur = $ex['currency'] ?? '';
    if (isset($_GET['from']) && $_GET['from']==='tutorial') {
        $message = 'Datos precargados desde el tutorial (costos en COP). Presiona “Resolver y Guardar” para realizar la operación.';
    } else {
        try {
            $resNW = nw_corner($supply,$demand,$costs);
            $resLC = least_cost($supply,$demand,$costs);
            $resVG = vogel($supply,$demand,$costs);
            db_transport_insert($pdo, 'noroeste', $supply, $demand, $costs, $resNW['allocation'], $resNW['steps'], $resNW['total_cost']);
            db_transport_insert($pdo, 'costo_minimo', $supply, $demand, $costs, $resLC['allocation'], $resLC['steps'], $resLC['total_cost']);
            db_transport_insert($pdo, 'vogel', $supply, $demand, $costs, $resVG['allocation'], $resVG['steps'], $resVG['total_cost']);
            $message = 'Ejemplo cargado y resuelto: se guardaron los tres métodos';
            $leftData = ['type'=>'transport','comparison3'=>['nw'=>$resNW,'lc'=>$resLC,'vg'=>$resVG,'supply'=>$supply,'demand'=>$demand,'costs'=>$costs,'name'=>$exampleName,'synopsis'=>$exampleSyn,'currency'=>$exampleCur]];
        } catch (Exception $e) { $message = 'Error: '.$e->getMessage(); }
    }
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && $section === 'decisions' && isset($_GET['dex']) && isset($decExamples[$_GET['dex']])) {
    $dx = $decExamples[$_GET['dex']];
    $prefillPayoffs = $dx['payoffs'];
    $a = count($prefillPayoffs); $s = count($prefillPayoffs[0]); $exampleNameDec = $dx['name'];
    if (isset($_GET['from']) && $_GET['from']==='tutorial') {
        $message = 'Datos precargados desde el tutorial (pagos en COP). Presiona “Calcular y Guardar” para realizar la operación.';
    } else {
        $scores = decision_scores($prefillPayoffs, $alpha);
        $optimal = decision_optimal($scores, $criterion);
        $leftData = ['type'=>'decisions','payoffs'=>$prefillPayoffs,'scores'=>$scores,'optimal'=>$optimal,'criterion'=>$criterion,'alpha'=>$alpha,'name'=>$exampleNameDec];
    }
}

if ($section === 'transport') {
    $filter = $_GET['filter'] ?? '';
    $ops = db_transport_list($pdo, $filter ?: null);
    $editOp = $editing ? db_transport_get($pdo, $editing) : null;
} else {
    $filter = $_GET['filter'] ?? '';
    $ops = db_decision_list($pdo, $filter ?: null);
    $editOp = $editing ? db_decision_get($pdo, $editing) : null;
}
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Dashboard</title><link rel="stylesheet" href="assets/style.css"><script src="https://cdn.jsdelivr.net/npm/chart.js"></script></head><body>
<header class="topbar"><div class="brand">Dashboard</div><button class="collapse-toggle" title="Ocultar/mostrar menú">☰</button></header>
<aside class="sidebar-left" id="sidebar">
    <div class="sidebar-group">
        <div class="sidebar-title toggle" data-target="sb-trans"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-truck"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg></span><span class="text">Transporte</span><span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-chevron-right"><polyline points="9 18 15 12 9 6"></polyline></svg></span></div>
        <div id="sb-trans" class="sidebar-items open">
            <a href="dashboard.php?section=transport"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-truck"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg></span><span class="text">Ingresar formulario</span></a>
            <div class="sidebar-title toggle" data-target="sb-trans-ex"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-folder"><path d="M3 7h5l2 2h11v9a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z"></path></svg></span><span class="text">Ejemplos</span></div>
            <div id="sb-trans-ex" class="sidebar-items">
                <?php foreach($examples as $k=>$ex): ?>
                    <a href="dashboard.php?section=transport&example=<?= $k ?>"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-bookmark"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg></span><span class="text"><?= htmlspecialchars($ex['name']) ?></span></a>
                <?php endforeach; ?>
                <form method="post" style="margin-top:8px" action="dashboard.php?section=transport">
                    <input type="hidden" name="clear_transport" value="1">
                    <button type="submit" class="btn danger"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-trash-2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg></span><span class="text">Borrar Transporte</span></button>
                </form>
            </div>
            <a href="dashboard.php?section=transport&view=registro"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-list"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3" y2="6"></line><line x1="3" y1="12" x2="3" y2="12"></line><line x1="3" y1="18" x2="3" y2="18"></line></svg></span><span class="text">Registro</span></a>
        </div>
    </div>
    <div class="sidebar-group">
        <div class="sidebar-title toggle" data-target="sb-dec"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-target"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg></span><span class="text">Decisiones</span><span class="arrow"><svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-chevron-right"><polyline points="9 18 15 12 9 6"></polyline></svg></span></div>
        <div id="sb-dec" class="sidebar-items open">
            <a href="dashboard.php?section=decisions&criterion=hurwicz"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-target"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg></span><span class="text">Ingresar formulario</span></a>
            <div class="sidebar-title toggle" data-target="sb-dec-ex"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-folder"><path d="M3 7h5l2 2h11v9a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V9a2 2 0 0 1 2-2z"></path></svg></span><span class="text">Ejemplos</span></div>
            <div id="sb-dec-ex" class="sidebar-items">
                <?php foreach($decExamples as $k=>$dx): ?>
                    <a href="dashboard.php?section=decisions&criterion=<?= htmlspecialchars($criterion) ?>&dex=<?= $k ?>"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-bookmark"><path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"></path></svg></span><span class="text"><?= htmlspecialchars($dx['name']) ?></span></a>
                <?php endforeach; ?>
                <form method="post" style="margin-top:8px" action="dashboard.php?section=decisions">
                    <input type="hidden" name="clear_decisions" value="1">
                    <button type="submit" class="btn danger"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-trash-2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg></span><span class="text">Borrar Decisiones</span></button>
                </form>
            </div>
            <a href="dashboard.php?section=decisions&view=registro"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-list"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3" y2="6"></line><line x1="3" y1="12" x2="3" y2="12"></line><line x1="3" y1="18" x2="3" y2="18"></line></svg></span><span class="text">Registro</span></a>
        </div>
    </div>
    <div class="sidebar-group">
        <div class="sidebar-title"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-user"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg></span><span class="text">Sesión</span></div>
        <a href="dashboard.php?section=home"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-home"><path d="M3 12l9-9 9 9"></path><path d="M9 21V12h6v9"></path><path d="M21 21h-6"></path><path d="M3 21h6"></path></svg></span><span class="text">Inicio</span></a>
        <a href="logout.php"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-lock"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg></span><span class="text">Salir</span></a>
        
    </div>
</aside>
<?php if ($section==='transport' || $section==='decisions'): ?>
<?php if ($view==='matrix'): ?><main class="split">
    <section class="left">
        <h2><?= $section==='transport' ? 'Modelo de Transporte' : 'Decisiones bajo Incertidumbre' ?></h2>
        <?php if ($message): ?><div class="notice"><?= htmlspecialchars($message) ?></div><?php endif; ?>
        <?php if ($section==='transport' && $leftData && isset($leftData['comparison3']) && isset($leftData['comparison3']['name'])): ?>
            <div class="notice"><strong>Caso:</strong> <?= htmlspecialchars($leftData['comparison3']['name']) ?></div>
        <?php elseif ($section==='transport' && isset($exampleName)): ?>
            <div class="notice"><strong>Caso:</strong> <?= htmlspecialchars($exampleName) ?></div>
        <?php endif; ?>
        <?php if ($section==='transport'): ?>
        <div class="controls compact">
            <form method="post" style="display:inline">
                <input type="hidden" name="validate_all" value="1">
                <button type="submit" class="btn">Validar entrada</button>
            </form>
            <div class="btn-group">
                <?php foreach($examples as $k=>$ex): ?>
                    <a class="btn" href="dashboard.php?section=transport&example=<?= $k ?>"><?= htmlspecialchars($ex['name']) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
        <form method="post" class="form">
            
            <div class="matrices">
                <div>
                    <label>Orígenes (n)</label>
                    <?php 
                        if (isset($prefillCosts)) { 
                            $n = count($prefillCosts); 
                            $m = count($prefillCosts[0]); 
                        } elseif ($editOp) { 
                            $ec = json_decode($editOp['costs'] ?? '[]', true); 
                            if (is_array($ec) && count($ec)>0 && is_array($ec[0])) { $n = count($ec); $m = count($ec[0]); } else { $n = isset($_GET['n']) ? max(1,(int)$_GET['n']) : 3; $m = isset($_GET['m']) ? max(1,(int)$_GET['m']) : 3; }
                        } else { 
                            $n = isset($_GET['n']) ? max(1,(int)$_GET['n']) : 3; 
                            $m = isset($_GET['m']) ? max(1,(int)$_GET['m']) : 3; 
                        }
                    ?>
                    <input type="number" name="n" min="1" max="8" value="<?= $n ?>" onchange="location.href='?section=transport&n='+this.value+'&m=<?= $m ?>'">
                    <label>Destinos (m)</label>
                    <input type="number" name="m" min="1" max="8" value="<?= $m ?>" onchange="location.href='?section=transport&n=<?= $n ?>&m='+this.value">
                    <div class="matrix-title">Costos</div>
                    <table class="matrix" id="costsTbl">
                        <thead>
                            <tr><th></th><?php for ($j=0;$j<$m;$j++): ?><th>Destino <?= $j+1 ?></th><?php endfor; ?><th>Acción</th></tr>
                        </thead>
                        <tbody>
                            <?php for ($i=0;$i<$n;$i++): ?><tr>
                                <td>Origen <?= $i+1 ?></td>
                                <?php for($j=0;$j<$m;$j++): ?>
                                    <td><input name="costs[<?= $i ?>][<?= $j ?>]" type="number" step="any" value="<?= htmlspecialchars(isset($prefillCosts) ? ($prefillCosts[$i][$j] ?? 0) : ($editOp ? (json_decode($editOp['costs'], true)[$i][$j] ?? 0) : 0)) ?>"></td>
                                <?php endfor; ?>
                                <td><button type="button" class="btn" onclick="delTransportRow(this)">Eliminar origen</button></td>
                            </tr><?php endfor; ?>
                        </tbody>
                    </table>
                    <div class="matrix-title">Oferta</div>
                    <table class="matrix"><tr id="supplyRow">
                        <?php for ($i=0;$i<$n;$i++): ?><td><input name="supply[<?= $i ?>]" type="number" step="any" value="<?= htmlspecialchars(isset($prefillSupply) ? ($prefillSupply[$i] ?? 0) : ($editOp ? (json_decode($editOp['supply'], true)[$i] ?? 0) : 0)) ?>"></td><?php endfor; ?>
                    </tr></table>
                    <div class="matrix-title">Demanda</div>
                    <table class="matrix"><tr>
                        <?php for ($j=0;$j<$m;$j++): ?><td><input name="demand[<?= $j ?>]" type="number" step="any" value="<?= htmlspecialchars(isset($prefillDemand) ? ($prefillDemand[$j] ?? 0) : ($editOp ? (json_decode($editOp['demand'], true)[$j] ?? 0) : 0)) ?>"></td><?php endfor; ?>
                    </tr></table>
                </div>
            </div>
            <button type="submit">Resolver y Guardar</button>
        </form>
        <?php if ($section==='transport'): ?>
            <?php if (isset($leftData['comparison3']['synopsis']) && $leftData['comparison3']['synopsis']): ?>
                <div class="notice" style="margin-top:8px"><?= htmlspecialchars($leftData['comparison3']['synopsis']) ?></div>
            <?php elseif (isset($exampleSyn) && $exampleSyn): ?>
                <div class="notice" style="margin-top:8px"><?= htmlspecialchars($exampleSyn) ?></div>
            <?php endif; ?>
        <?php endif; ?>
        <?php else: ?>
        <form method="post" class="form">
            <input type="hidden" name="criterion" value="<?= htmlspecialchars($criterion) ?>">
            <?php if (isset($prefillPayoffs)) { $a = count($prefillPayoffs); $s = count($prefillPayoffs[0]); } else { $a = isset($_GET['a']) ? max(1,(int)$_GET['a']) : 3; $s = isset($_GET['s']) ? max(1,(int)$_GET['s']) : 3; } ?>
            <label>Acciones (a)</label>
            <input type="number" name="a" min="1" max="8" value="<?= $a ?>" onchange="location.href='?section=decisions&criterion=<?= $criterion ?>&a='+this.value+'&s=<?= $s ?>'">
            <label>Estados (s)</label>
            <input type="number" name="s" min="1" max="8" value="<?= $s ?>" onchange="location.href='?section=decisions&criterion=<?= $criterion ?>&a=<?= $a ?>&s='+this.value">
            <?php if ($criterion==='hurwicz'): ?>
            <label>Coeficiente de optimismo (α)</label>
            <input type="number" name="alpha" min="0" max="1" step="0.01" value="<?= htmlspecialchars(isset($editOp['alpha']) ? $editOp['alpha'] : 0.5) ?>" title="Si no ingresas α, se usa 0.5 (neutral)">
            <div style="opacity:.75;font-size:.95em">Si dejas α vacío o sin modificar, se toma 0.5 por defecto para equilibrar optimismo y pesimismo.</div>
            <?php endif; ?>
            <div class="matrix-title">Matriz de pagos</div>
            <table class="matrix" id="payoffsTbl">
                <thead>
                    <tr><th></th><?php for ($j=0;$j<$s;$j++): ?><th>Estado <?= $j+1 ?></th><?php endfor; ?><th>Acción</th></tr>
                </thead>
                <tbody>
                    <?php for ($i=0;$i<$a;$i++): ?><tr>
                        <td>Opción <?= chr(65+$i) ?></td>
                        <?php for($j=0;$j<$s;$j++): ?>
                            <td><input name="payoffs[<?= $i ?>][<?= $j ?>]" type="number" step="any" value="<?= htmlspecialchars(isset($prefillPayoffs) ? ($prefillPayoffs[$i][$j] ?? 0) : ($editOp ? (json_decode($editOp['payoffs'], true)[$i][$j] ?? 0) : 0)) ?>"></td>
                        <?php endfor; ?>
                        <td><button type="button" class="btn" onclick="delDecisionRow(this)">Eliminar opción</button></td>
                    </tr><?php endfor; ?>
                </tbody>
            </table>
            <div class="controls" style="margin-top:8px">
                <?php foreach($decExamples as $k=>$dx): ?>
                    <a class="btn" href="dashboard.php?section=decisions&criterion=<?= htmlspecialchars($criterion) ?>&dex=<?= $k ?>">Ejemplo <?= strtoupper($k) ?>: <?= htmlspecialchars($dx['name']) ?></a>
                <?php endforeach; ?>
            </div>
            <button type="submit">Calcular y Guardar</button>
        </form>
        <?php endif; ?>
    </section>
    <section class="right">
        <?php if ($section==='transport'): ?>
            <?php if ($leftData && $leftData['type']==='transport' && isset($leftData['res'])): $res=$leftData['res']; ?>
                <h3>Resultados</h3>
                <?php $bestI=-1; $bestJ=-1; $bestC=INF; if(isset($leftData['costs'])){ for($ii=0;$ii<count($res['allocation']);$ii++){ for($jj=0;$jj<count($res['allocation'][$ii]);$jj++){ $x=(float)$res['allocation'][$ii][$jj]; if($x>0){ $c=(float)$leftData['costs'][$ii][$jj]; if($c<$bestC){ $bestC=$c; $bestI=$ii; $bestJ=$jj; } } } } } ?>
                <table class="matrix">
                    <?php for ($i=0;$i<count($res['allocation']);$i++): ?><tr><?php for($j=0;$j<count($res['allocation'][$i]);$j++): $cls = ($i===$bestI && $j===$bestJ) ? ' class="best-highlight pulse"' : ''; ?>
                        <td<?= $cls ?>><?= htmlspecialchars($res['allocation'][$i][$j]) ?></td>
                    <?php endfor; ?></tr><?php endfor; ?>
                </table>
                <div class="notice">Costo total: <?= htmlspecialchars(number_format($res['total_cost'],2)) ?></div>
                <h3>Paso a paso</h3>
                <div>
                    <?php foreach ($res['steps'] as $st): $i=$st['cell'][0]; $j=$st['cell'][1]; ?>
                        <div>Celda (<?= $i+1 ?>,<?= $j+1 ?>): asignar <?= $st['alloc'] ?> con costo <?= $st['cost'] ?><?= isset($st['penalty'])? ', penalidad '.$st['penalty']:'' ?></div>
                    <?php endforeach; ?>
                </div>
                <div class="notice">
                    <?php if ($method==='noroeste'): ?>Se inicia en la esquina superior izquierda y en cada paso se asigna el mínimo entre la oferta y demanda de la celda actual; cuando se agota la oferta se avanza a la siguiente fila, si se agota la demanda se avanza a la siguiente columna.<?php elseif ($method==='costo_minimo'): ?>En cada paso se selecciona la celda disponible con menor costo unitario y se asigna el mínimo entre su oferta y demanda; al agotarse una fila/columna se descarta del análisis y se continúa con la siguiente celda de menor costo.<?php else: ?>Se aplica el criterio del método elegido para construir la solución inicial.<?php endif; ?>
                </div>
                <div class="notice">Fórmula del costo total: C = Σ<sub>i</sub>Σ<sub>j</sub> c[i,j] · x[i,j], donde c[i,j] es el costo unitario y x[i,j] la cantidad asignada en la celda (i,j).</div>
                <div class="notice">Restricciones: Σ<sub>j</sub> x[i,j] = Oferta<sub>i</sub> para todo i; Σ<sub>i</sub> x[i,j] = Demanda<sub>j</sub> para todo j; x[i,j] ≥ 0.</div>
                <?php [$S0,$D0,$C0,$dum0] = transport_balance($leftData['supply'],$leftData['demand'],$leftData['costs']); $rS=$S0; $rD=$D0; $iters=[]; foreach ($res['steps'] as $k=>$st) { $ii=$st['cell'][0]; $jj=$st['cell'][1]; $rS[$ii] -= $st['alloc']; $rD[$jj] -= $st['alloc']; $iters[] = ['k'=>$k+1,'cell'=>$st['cell'],'alloc'=>$st['alloc'],'cost'=>$st['cost'],'rS'=>$rS,'rD'=>$rD]; } ?>
                <h3>Iteraciones de oferta y demanda</h3>
                <table class="list">
                    <thead><tr><th>Paso</th><th>Celda</th><th>Asignación</th><th>Costo</th><th>Oferta restante</th><th>Demanda restante</th></tr></thead>
                    <tbody>
                    <?php foreach ($iters as $it): $ci=$it['cell'][0]; $cj=$it['cell'][1]; ?>
                        <tr>
                            <td><?= (int)$it['k'] ?></td>
                            <td>(<?= $ci+1 ?>,<?= $cj+1 ?>)</td>
                            <td><?= $it['alloc'] ?></td>
                            <td><?= $it['cost'] ?></td>
                            <td><?= implode(',', array_map('strval', $it['rS'])) ?></td>
                            <td><?= implode(',', array_map('strval', $it['rD'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
                <div class="controls"><button type="button" class="btn" onclick="openGraph()">Mostrar gráfico</button></div>
            <?php endif; ?>
            <?php if ($leftData && $leftData['type']==='transport' && isset($leftData['comparison_dyn'])): $cmp=$leftData['comparison_dyn']; $methods=$cmp['methods']; $n=count($cmp['supply']); $m=count($cmp['demand']); $labels=['noroeste'=>'Esquina Noroeste','costo_minimo'=>'Costo mínimo','vogel'=>'Vogel']; ?>
                <h3>Comparación de métodos seleccionados</h3>
                <?php 
                    $bestMethodName = ($best===$nw['total_cost']) ? 'Noroeste' : (($best===$lc['total_cost']) ? 'Costo mínimo' : 'Vogel');
                    $bestRes = ($bestMethodName==='Noroeste') ? $nw : (($bestMethodName==='Costo mínimo') ? $lc : $vg);
                    $rowsRec = [];
                    for($ii=0;$ii<count($bestRes['allocation']);$ii++){
                        for($jj=0;$jj<count($bestRes['allocation'][$ii]);$jj++){
                            $x = (float)$bestRes['allocation'][$ii][$jj]; if($x>0){ $c=(float)$cmp['costs'][$ii][$jj]; $rowsRec[]=['i'=>$ii,'j'=>$jj,'x'=>$x,'c'=>$c]; }
                        }
                    }
                    usort($rowsRec,function($a,$b){ if($a['c']===$b['c']) return $b['x']<$a['x']? -1:1; return ($a['c']<$b['c'])?-1:1; });
                    $topI = isset($rowsRec[0]) ? $rowsRec[0]['i'] : -1; $topJ = isset($rowsRec[0]) ? $rowsRec[0]['j'] : -1;
                ?>
                <?php 
                    $bestVal = min($nw['total_cost'],$lc['total_cost'],$vg['total_cost']);
                    $winners = [];
                    if (abs($nw['total_cost']-$bestVal)<1e-9) $winners['Noroeste']=true;
                    if (abs($lc['total_cost']-$bestVal)<1e-9) $winners['Costo mínimo']=true;
                    if (abs($vg['total_cost']-$bestVal)<1e-9) $winners['Vogel']=true;
                    $pickCell = function($alloc,$costs){ $bestI=-1;$bestJ=-1;$bestC=INF; for($i=0;$i<count($alloc);$i++){ for($j=0;$j<count($alloc[$i]);$j++){ $x=(float)$alloc[$i][$j]; if($x>0){ $c=(float)$costs[$i][$j]; if($c<$bestC){ $bestC=$c; $bestI=$i; $bestJ=$j; } } } } return [$bestI,$bestJ]; };
                    [$nwI,$nwJ] = $pickCell($nw['allocation'],$cmp['costs']);
                    [$lcI,$lcJ] = $pickCell($lc['allocation'],$cmp['costs']);
                    [$vgI,$vgJ] = $pickCell($vg['allocation'],$cmp['costs']);
                ?>
                <div class="grid3">
                    <?php foreach ($methods as $code=>$res): ?>
                    <div>
                        <div class="matrix-title"><?= $labels[$code] ?? $code ?></div>
                        <table class="matrix">
                            <?php for ($i=0;$i<$n;$i++): ?><tr><?php for($j=0;$j<$m;$j++): ?>
                                <td>
                                    <div>Costo <?= htmlspecialchars($cmp['costs'][$i][$j]) ?></div>
                                    <div class="alloc-val-sm">Asignación <?= htmlspecialchars($res['allocation'][$i][$j]) ?></div>
                                </td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <div class="notice">Costo total: <?= htmlspecialchars(number_format($res['total_cost'],2)) ?></div>
                        <h4>Paso a paso</h4>
                        <div>
                            <?php foreach ($res['steps'] as $st): $ii=$st['cell'][0]; $jj=$st['cell'][1]; ?>
                                <div>Celda (<?= $ii+1 ?>,<?= $jj+1 ?>): asignar <?= $st['alloc'] ?> con costo <?= $st['cost'] ?><?= isset($st['penalty'])? ', penalidad '.$st['penalty']:'' ?></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="notice">
                            <?php if ($code==='noroeste'): ?>Se inicia en la esquina superior izquierda; se asigna el mínimo entre oferta y demanda y se avanza por filas/columnas al agotarse.<?php elseif ($code==='costo_minimo'): ?>Se elige la celda de menor costo disponible y se asigna el mínimo entre oferta y demanda; se descartan filas/columnas agotadas.<?php else: ?>Se calculan penalidades por fila/columna y se asigna en la celda de menor costo de la fila/columna con mayor penalidad.<?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php $best = INF; foreach($methods as $code=>$res){ if($res['total_cost']<$best) $best=$res['total_cost']; } $winners=[]; foreach($methods as $code=>$res){ if (abs($res['total_cost']-$best)<1e-9) $winners[]=$labels[$code]??$code; } ?>
                <div class="notice">
                    <?php if (count($winners)>1): ?>Empate: <?= implode(', ', $winners) ?> arrojan el mismo menor costo (<?= htmlspecialchars(number_format($best,2)) ?>).<?php else: ?>Método con menor costo: <?= $winners[0] ?> (<?= htmlspecialchars(number_format($best,2)) ?>).<?php endif; ?>
                </div>
                <div class="notice">Fórmula del costo total: C = Σ<sub>i</sub>Σ<sub>j</sub> c[i,j] · x[i,j]. Restricciones: Σ<sub>j</sub> x[i,j] = Oferta<sub>i</sub>; Σ<sub>i</sub> x[i,j] = Demanda<sub>j</sub>; x[i,j] ≥ 0.</div>
                <div class="controls"><button type="button" class="btn" onclick="openGraph()">Mostrar gráfico</button></div>
                <?php 
                    $routesRec = [];
                    $getBestRoute = function($alloc,$costs){ $bi=-1;$bj=-1;$bc=INF;$bx=0; for($i=0;$i<count($alloc);$i++){ for($j=0;$j<count($alloc[$i]);$j++){ $x=(float)$alloc[$i][$j]; if($x>0){ $c=(float)$costs[$i][$j]; if($c<$bc){ $bc=$c; $bi=$i; $bj=$j; $bx=$x; } } } } return [$bi,$bj,$bx,$bc]; };
                    if (abs($nw['total_cost']-$best)<1e-9) { [$bi,$bj,$bx,$bc] = $getBestRoute($nw['allocation'],$cmp['costs']); if($bi>=0) $routesRec[]=['Método'=>'Noroeste','i'=>$bi,'j'=>$bj,'x'=>$bx,'c'=>$bc]; }
                    if (abs($lc['total_cost']-$best)<1e-9) { [$bi,$bj,$bx,$bc] = $getBestRoute($lc['allocation'],$cmp['costs']); if($bi>=0) $routesRec[]=['Método'=>'Costo mínimo','i'=>$bi,'j'=>$bj,'x'=>$bx,'c'=>$bc]; }
                    if (abs($vg['total_cost']-$best)<1e-9) { [$bi,$bj,$bx,$bc] = $getBestRoute($vg['allocation'],$cmp['costs']); if($bi>=0) $routesRec[]=['Método'=>'Vogel','i'=>$bi,'j'=>$bj,'x'=>$bx,'c'=>$bc]; }
                ?>
                <?php if(count($routesRec)>0): ?>
                <h4>Mejor origen-destino según comparación</h4>
                <table class="list">
                    <thead><tr><th>Método</th><th>Origen</th><th>Destino</th><th>Asignación</th><th>Costo unitario</th></tr></thead>
                    <tbody>
                        <?php foreach($routesRec as $r): ?>
                        <tr><td><?= $r['Método'] ?></td><td>Origen <?= $r['i']+1 ?></td><td>Destino <?= $r['j']+1 ?></td><td><?= number_format($r['x'],2) ?></td><td><?= number_format($r['c'],2) ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php 
                    $sumUnits = function(array $alloc){ $s=0; for($ii=0;$ii<count($alloc);$ii++){ for($jj=0;$jj<count($alloc[$ii]);$jj++){ $s += (float)$alloc[$ii][$jj]; } } return $s; };
                    $sortedCells = function(array $alloc, array $costs){ $cells=[]; for($ii=0;$ii<count($alloc);$ii++){ for($jj=0;$jj<count($alloc[$ii]);$jj++){ $x=(float)$alloc[$ii][$jj]; if($x>0){ $cells[]=['i'=>$ii,'j'=>$jj,'x'=>$x,'c'=>(float)$costs[$ii][$jj]]; } } } usort($cells,function($a,$b){ if($a['c']===$b['c']) return ($b['x']<$a['x'])?-1:1; return ($a['c']<$b['c'])?-1:1; }); return $cells; };
                    $explain = [];
                    foreach($routesRec as $r){
                        $m = $r['Método'];
                        $resM = ($m==='Noroeste') ? $nw : (($m==='Costo mínimo') ? $lc : $vg);
                        $avg = ($sumUnits($resM['allocation'])>0) ? ($resM['total_cost']/$sumUnits($resM['allocation'])) : 0;
                        $cells = $sortedCells($resM['allocation'],$cmp['costs']);
                        $delta = null; if(count($cells)>1){ $delta = $cells[1]['c'] - $cells[0]['c']; }
                        $contrib = $r['x']*$r['c'];
                        $pct = ($resM['total_cost']>0) ? ($contrib/$resM['total_cost']*100.0) : 0;
                        $explain[] = [
                            'm'=>$m,
                            'i'=>$r['i'],'j'=>$r['j'],'x'=>$r['x'],'c'=>$r['c'],
                            'avg'=>$avg,'delta'=>$delta,'pct'=>$pct,
                        ];
                    }
                ?>
                <div class="notice">
                    <?php foreach($explain as $e): ?>
                        <div>
                            <?= $e['m'] ?>: se recomienda Origen <?= $e['i']+1 ?> → Destino <?= $e['j']+1 ?> porque su costo unitario (<?= number_format($e['c'],2) ?>) es el menor entre las asignaciones positivas del método y está por debajo del costo unitario promedio (<?= number_format($e['avg'],4) ?>)<?= ($e['delta']!==null)? (', ahorrando aproximadamente '.number_format($e['delta'],2).' por unidad frente a la siguiente alternativa') : '' ?>. Contribuye <?= number_format($e['pct'],2) ?>% del costo total y respeta la oferta y demanda vigentes en esa iteración.
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            <?php endif; ?>
            <?php if ($leftData && $leftData['type']==='transport' && isset($leftData['comparison3'])): $cmp=$leftData['comparison3']; $nw=$cmp['nw']; $lc=$cmp['lc']; $vg=$cmp['vg']; ?>
                <h3>Comparación de métodos<?= isset($cmp['name']) ? ' — '.$cmp['name'] : '' ?></h3>
                <div class="notice">Se muestran tres soluciones iniciales para el mismo problema: Esquina Noroeste (regla posicional), Costo mínimo (greedy por costo) y Vogel (greedy con penalidades). Cada tabla indica el costo por celda y la asignación resultante; debajo verás el costo total y el paso a paso del algoritmo.</div>
                <div class="controls">
                    <button type="button" onclick="animateAllocation(<?= json_encode($nw['steps']) ?>,'tableNW')">Animar Noroeste</button>
                    <button type="button" onclick="animateAllocation(<?= json_encode($lc['steps']) ?>,'tableLC')">Animar Costo mínimo</button>
                    <button type="button" onclick="animateAllocation(<?= json_encode($vg['steps']) ?>,'tableVG')">Animar Vogel</button>
                </div>
                <div class="grid3">
                    <div>
                        <div class="matrix-title">Esquina Noroeste</div>
                        <table class="matrix" id="tableNW">
                            <?php $n=count($cmp['supply']); $m=count($cmp['demand']); for ($i=0;$i<$n;$i++): ?><tr><?php for($j=0;$j<$m;$j++): ?>
                                <td data-i="<?= $i ?>" data-j="<?= $j ?>"<?= (isset($winners['Noroeste']) && $i===$nwI && $j===$nwJ)?' class="best-highlight pulse"':'' ?>>
                                    <div>Costo <?= htmlspecialchars($cmp['costs'][$i][$j]) ?></div>
                                    <span class="alloc-val"></span>
                                </td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <div class="notice">Costo total: <?= htmlspecialchars(number_format($nw['total_cost'],2)) ?></div>
                        <h4>Paso a paso</h4>
                        <div>
                            <?php foreach ($nw['steps'] as $st): $i=$st['cell'][0]; $j=$st['cell'][1]; ?>
                                <div>Celda (<?= $i+1 ?>,<?= $j+1 ?>): asignar <?= $st['alloc'] ?> con costo <?= $st['cost'] ?></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="notice">Se inicia en la esquina superior izquierda; en cada paso se asigna el mínimo entre la oferta y demanda y se avanza por filas/columnas al agotarse.</div>
                        <?php $remSNW=$cmp['supply']; $remDNW=$cmp['demand']; $allocNWIter=array_fill(0,$n,array_fill(0,$m,0.0)); ?>
                        <h4>Detalle de iteraciones (Noroeste)</h4>
                        <table class="list">
                            <thead>
                                <tr><th>Iteración</th><th>Celda</th><th>Costo</th><th>Asignación</th><th>Oferta restante</th><th>Demanda restante</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($nw['steps'] as $k=>$st): $i=$st['cell'][0]; $j=$st['cell'][1]; $x=$st['alloc']; $allocNWIter[$i][$j]+=$x; $remSNW[$i]-=$x; $remDNW[$j]-=$x; ?>
                                <tr>
                                    <td><?= $k+1 ?></td>
                                    <td>(<?= $i+1 ?>,<?= $j+1 ?>)</td>
                                    <td><?= number_format($st['cost'],2) ?></td>
                                    <td><?= number_format($x,2) ?></td>
                                    <td><?= number_format($remSNW[$i],2) ?></td>
                                    <td><?= number_format($remDNW[$j],2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <h4>Matriz por iteración (Noroeste)</h4>
                        <?php $snap=array_fill(0,$n,array_fill(0,$m,0.0)); foreach($nw['steps'] as $k=>$st){ $i=$st['cell'][0]; $j=$st['cell'][1]; $snap[$i][$j]+=$st['alloc']; ?>
                        <div class="matrix-title">Iteración <?= $k+1 ?></div>
                        <table class="matrix">
                            <?php for($ii=0;$ii<$n;$ii++): ?><tr><?php for($jj=0;$jj<$m;$jj++): ?>
                                <td><?= number_format($snap[$ii][$jj],2) ?></td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <?php } ?>
                    </div>
                    <div>
                        <div class="matrix-title">Costo mínimo</div>
                        <table class="matrix" id="tableLC">
                            <?php $n=count($cmp['supply']); $m=count($cmp['demand']); for ($i=0;$i<$n;$i++): ?><tr><?php for($j=0;$j<$m;$j++): ?>
                                <td data-i="<?= $i ?>" data-j="<?= $j ?>"<?= (isset($winners['Costo mínimo']) && $i===$lcI && $j===$lcJ)?' class="best-highlight pulse"':'' ?>>
                                    <div>Costo <?= htmlspecialchars($cmp['costs'][$i][$j]) ?></div>
                                    <span class="alloc-val"></span>
                                </td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <div class="notice">Costo total: <?= htmlspecialchars(number_format($lc['total_cost'],2)) ?></div>
                        <h4>Paso a paso</h4>
                        <div>
                            <?php foreach ($lc['steps'] as $st): $i=$st['cell'][0]; $j=$st['cell'][1]; ?>
                                <div>Celda (<?= $i+1 ?>,<?= $j+1 ?>): asignar <?= $st['alloc'] ?> con costo <?= $st['cost'] ?></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="notice">Se elige la celda de menor costo disponible y se asigna el mínimo entre oferta y demanda; se descartan filas/columnas agotadas.</div>
                        <?php $remSLC=$cmp['supply']; $remDLC=$cmp['demand']; ?>
                        <h4>Detalle de iteraciones (Costo mínimo)</h4>
                        <table class="list">
                            <thead>
                                <tr><th>Iteración</th><th>Celda</th><th>Costo</th><th>Asignación</th><th>Oferta restante</th><th>Demanda restante</th></tr>
                            </thead>
                            <tbody>
                                <?php $snapLC=array_fill(0,$n,array_fill(0,$m,0.0)); foreach($lc['steps'] as $k=>$st): $i=$st['cell'][0]; $j=$st['cell'][1]; $x=$st['alloc']; $snapLC[$i][$j]+=$x; $remSLC[$i]-=$x; $remDLC[$j]-=$x; ?>
                                <tr>
                                    <td><?= $k+1 ?></td>
                                    <td>(<?= $i+1 ?>,<?= $j+1 ?>)</td>
                                    <td><?= number_format($st['cost'],2) ?></td>
                                    <td><?= number_format($x,2) ?></td>
                                    <td><?= number_format($remSLC[$i],2) ?></td>
                                    <td><?= number_format($remDLC[$j],2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <h4>Matriz por iteración (Costo mínimo)</h4>
                        <?php $snap=array_fill(0,$n,array_fill(0,$m,0.0)); foreach($lc['steps'] as $k=>$st){ $i=$st['cell'][0]; $j=$st['cell'][1]; $snap[$i][$j]+=$st['alloc']; ?>
                        <div class="matrix-title">Iteración <?= $k+1 ?></div>
                        <table class="matrix">
                            <?php for($ii=0;$ii<$n;$ii++): ?><tr><?php for($jj=0;$jj<$m;$jj++): ?>
                                <td><?= number_format($snap[$ii][$jj],2) ?></td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <?php } ?>
                    </div>
                    <div>
                        <div class="matrix-title">Vogel</div>
                        <table class="matrix" id="tableVG">
                            <?php $n=count($cmp['supply']); $m=count($cmp['demand']); for ($i=0;$i<$n;$i++): ?><tr><?php for($j=0;$j<$m;$j++): ?>
                                <td data-i="<?= $i ?>" data-j="<?= $j ?>"<?= (isset($winners['Vogel']) && $i===$vgI && $j===$vgJ)?' class="best-highlight pulse"':'' ?>>
                                    <div>Costo <?= htmlspecialchars($cmp['costs'][$i][$j]) ?></div>
                                    <span class="alloc-val"></span>
                                </td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <div class="notice">Costo total: <?= htmlspecialchars(number_format($vg['total_cost'],2)) ?></div>
                        <h4>Paso a paso</h4>
                        <div>
                            <?php foreach ($vg['steps'] as $st): $i=$st['cell'][0]; $j=$st['cell'][1]; ?>
                                <div>Celda (<?= $i+1 ?>,<?= $j+1 ?>): asignar <?= $st['alloc'] ?> con costo <?= $st['cost'] ?><?= isset($st['penalty'])? ', penalidad '.$st['penalty']:'' ?></div>
                            <?php endforeach; ?>
                        </div>
                        <div class="notice">Se calculan penalidades por fila/columna y se asigna en la celda de menor costo de la fila/columna con mayor penalidad.</div>
                        <?php $remS=$cmp['supply']; $remD=$cmp['demand']; ?>
                        <h4>Detalle de iteraciones (Vogel)</h4>
                        <table class="list">
                            <thead>
                                <tr><th>Iteración</th><th>Penalidad</th><th>Selección</th><th>Índice</th><th>Celda</th><th>Costo</th><th>Asignación</th><th>Oferta restante</th><th>Demanda restante</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($vg['steps'] as $k=>$st): $i=$st['cell'][0]; $j=$st['cell'][1]; $x=$st['alloc']; $remS[$i]-=$x; $remD[$j]-=$x; $tipo=(($st['choice']['type']??'')==='row'?'Fila':(($st['choice']['type']??'')==='col'?'Columna':'')); $idxLabel=isset($st['choice']['index'])?($tipo.' '.((int)$st['choice']['index']+1)) : ''; ?>
                                <tr>
                                    <td><?= $k+1 ?></td>
                                    <td><?= isset($st['penalty']) ? number_format($st['penalty'],2) : '0.00' ?></td>
                                    <td><?= htmlspecialchars($tipo) ?></td>
                                    <td><?= htmlspecialchars($idxLabel) ?></td>
                                    <td>(<?= $i+1 ?>,<?= $j+1 ?>)</td>
                                    <td><?= number_format($st['cost'],2) ?></td>
                                    <td><?= number_format($x,2) ?></td>
                                    <td><?= number_format($remS[$i],2) ?></td>
                                    <td><?= number_format($remD[$j],2) ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <h4>Matriz por iteración (Vogel)</h4>
                        <?php $snap=array_fill(0,$n,array_fill(0,$m,0.0)); foreach($vg['steps'] as $k=>$st){ $i=$st['cell'][0]; $j=$st['cell'][1]; $snap[$i][$j]+=$st['alloc']; ?>
                        <div class="matrix-title">Iteración <?= $k+1 ?></div>
                        <table class="matrix">
                            <?php for($ii=0;$ii<$n;$ii++): ?><tr><?php for($jj=0;$jj<$m;$jj++): ?>
                                <td><?= number_format($snap[$ii][$jj],2) ?></td>
                            <?php endfor; ?></tr><?php endfor; ?>
                        </table>
                        <?php } ?>
                        <h4>Asignaciones finales (Vogel)</h4>
                        <table class="list">
                            <thead>
                                <tr><th>Celda</th><th>Costo unitario</th><th>Asignación</th><th>Contribución al costo</th></tr>
                            </thead>
                            <tbody>
                                <?php for($i=0;$i<count($vg['allocation']);$i++): for($j=0;$j<count($vg['allocation'][$i]);$j++): $x=$vg['allocation'][$i][$j]; if($x>0){ $c=$cmp['costs'][$i][$j]; ?>
                                <tr>
                                    <td>(<?= $i+1 ?>,<?= $j+1 ?>)</td>
                                    <td><?= number_format($c,2) ?></td>
                                    <td><?= number_format($x,2) ?></td>
                                    <td><?= number_format($x*$c,2) ?></td>
                                </tr>
                                <?php } endfor; endfor; ?>
                            </tbody>
                        </table>
                        <div class="notice">En el gráfico comparativo, valores más altos indican mayor costo total (menos favorable); valores más bajos indican menor costo (más favorable). El color verde identifica el mejor costo, rojo el peor, y naranja valores intermedios.</div>
                    </div>
                </div>
                <?php $best = min($nw['total_cost'],$lc['total_cost'],$vg['total_cost']); $lab=[]; if (abs($nw['total_cost']-$best)<1e-9) $lab[]='Noroeste'; if (abs($lc['total_cost']-$best)<1e-9) $lab[]='Costo mínimo'; if (abs($vg['total_cost']-$best)<1e-9) $lab[]='Vogel'; ?>
                <div class="notice">
                    <?php if (count($lab)>1): ?>Empate: <?= implode(', ', $lab) ?> arrojan el mismo menor costo (<?= htmlspecialchars(number_format($best,2)) ?>).<?php else: ?>Método con menor costo: <?= $lab[0] ?> (<?= htmlspecialchars(number_format($best,2)) ?>).<?php endif; ?>
                </div>
                <div class="notice">Fórmula del costo total: C = Σ<sub>i</sub>Σ<sub>j</sub> c[i,j] · x[i,j], donde c[i,j] es el costo unitario y x[i,j] la cantidad asignada. Restricciones: Σ<sub>j</sub> x[i,j] = Oferta<sub>i</sub> para todo i; Σ<sub>i</sub> x[i,j] = Demanda<sub>j</sub> para todo j; x[i,j] ≥ 0.</div>
                <?php 
                    $sumUnits = function(array $alloc){ $s=0; for($ii=0;$ii<count($alloc);$ii++){ for($jj=0;$jj<count($alloc[$ii]);$jj++){ $s += (float)$alloc[$ii][$jj]; } } return $s; };
                    $uNW=$sumUnits($nw['allocation']); $uLC=$sumUnits($lc['allocation']); $uVG=$sumUnits($vg['allocation']);
                    $avgNW = $uNW>0 ? ($nw['total_cost']/$uNW) : 0; $avgLC = $uLC>0 ? ($lc['total_cost']/$uLC) : 0; $avgVG = $uVG>0 ? ($vg['total_cost']/$uVG) : 0;
                    $stepsNW = count($nw['steps']); $stepsLC = count($lc['steps']); $stepsVG = count($vg['steps']);
                ?>
                <h4>Resumen de métodos</h4>
                <table class="list">
                    <thead><tr><th>Método</th><th>Costo total</th><th>Unidades transportadas</th><th>Costo unitario promedio</th><th>Pasos</th></tr></thead>
                    <tbody>
                        <tr><td>Noroeste</td><td><?= htmlspecialchars(number_format($nw['total_cost'],2)) ?></td><td><?= htmlspecialchars(number_format($uNW,2)) ?></td><td><?= htmlspecialchars(number_format($avgNW,4)) ?></td><td><?= (int)$stepsNW ?></td></tr>
                        <tr><td>Costo mínimo</td><td><?= htmlspecialchars(number_format($lc['total_cost'],2)) ?></td><td><?= htmlspecialchars(number_format($uLC,2)) ?></td><td><?= htmlspecialchars(number_format($avgLC,4)) ?></td><td><?= (int)$stepsLC ?></td></tr>
                        <tr><td>Vogel</td><td><?= htmlspecialchars(number_format($vg['total_cost'],2)) ?></td><td><?= htmlspecialchars(number_format($uVG,2)) ?></td><td><?= htmlspecialchars(number_format($avgVG,4)) ?></td><td><?= (int)$stepsVG ?></td></tr>
                    </tbody>
                </table>
                <div class="notice">Interpretación: menor <strong>costo total</strong> y menor <strong>costo unitario promedio</strong> indican una solución más favorable. En el gráfico, barras más altas significan mayor costo (menos favorable); verde = mejor (menor costo), rojo = peor (mayor costo), naranja = intermedio.</div>
                <div class="controls"><button type="button" class="btn" onclick="openGraph()">Mostrar gráfico</button></div>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($leftData && $leftData['type']==='decisions'): $scores=$leftData['scores']; $optimal=$leftData['optimal']; $crit=$leftData['criterion']; $alpha=$leftData['alpha']; $selected=$scores[$crit]; ?>
                <h3>Resultados</h3>
                <table class="list">
                    <thead><tr><th>Opción</th><th>Puntaje</th></tr></thead>
                    <tbody>
                        <?php $maxVal = max($selected); $minVal = min($selected); for ($i=0;$i<count($selected);$i++): $label='Opción '.chr(65+$i); $val=$selected[$i]; $cls = ($i===$optimal)?' class="hl-green"':((abs($val-$minVal)<1e-9)?' class="hl-red"':' class="hl-amber"'); ?>
                        <tr<?= $cls ?>><td><?= $label ?></td><td><?= number_format($val,2) ?></td></tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                <div class="notice">Guía: si buscas la ruta más optimista ante incertidumbre usa Maximax; si prefieres asegurar un resultado mínimo usa Maximin; si consideras estados igual de probables usa Laplace; si combinas optimismo y cautela usa Hurwicz ajustando α para tu nivel de confianza.</div>
                <?php 
                    $maxVal = max($selected);
                    $ties = [];
                    for ($i=0;$i<count($selected);$i++) if (abs($selected[$i]-$maxVal) < 1e-9) $ties[] = 'Opción '.chr(65+$i);
                    $alphaShow = number_format(($alpha??0.5),2);
                    $why = ($crit==='maximax'?
                        'Se elige la opción con mayor pago máximo entre estados.'
                        :($crit==='maximin'?
                            'Se elige la opción con el mayor de los pagos mínimos.'
                            :($crit==='laplace'?
                                'Se promedian los pagos y se elige el mayor promedio.'
                                :'Se pondera mejor y peor pago con α='.$alphaShow.', eligiendo el mayor puntaje.'
                            )));
                    $labelText = count($ties)>1 ? ('Empate: '.implode(', ', $ties)) : ('Mejor decisión: '.$ties[0]);
                ?>
                <div class="notice"><?= $labelText ?> porque <?= $why ?> Puntaje <?= strtoupper($crit) ?>: <?= number_format($maxVal,2) ?>.</div>
                <?php if ($crit==='hurwicz'): ?>
                <?php $alphaShow2 = number_format(($alpha!==null ? $alpha : 0.5),2); ?>
                <div class="notice">Hurwicz usa α para ponderar mejor y peor resultado: con α→1 se favorece el mejor caso; con α→0 se favorece el peor caso. <?= ($alpha===null) ? 'No ingresaste α; se usó α=0.50 por defecto (neutral).' : ('Usaste α='.$alphaShow2.'.') ?></div>
                <?php endif; ?>
                <?php $idxBest = count($ties)>1 ? array_search('Opción '.chr(65+$optimal), $ties) !== false ? $optimal : (int)substr($ties[0], -1) : $optimal; $idxBest = $optimal; ?>
                <h3>Explicación del puntaje</h3>
                <div class="notice">
                    <?php $mx=$scores['maximax'][$optimal]; $mn=$scores['maximin'][$optimal]; $av=$scores['laplace'][$optimal]; $hz=$scores['hurwicz'][$optimal]; $alphaUsed = $alpha!==null ? $alpha : 0.5; ?>
                    <div>Opción <?= chr(65+$optimal) ?>: máximo = <?= number_format($mx,2) ?>, mínimo = <?= number_format($mn,2) ?>, promedio = <?= number_format($av,2) ?>, Hurwicz(α=<?= number_format($alphaUsed,2) ?>) = <?= number_format($hz,2) ?>.</div>
                    <div>Como el criterio activo es <?= strtoupper($crit) ?>, se compara el valor correspondiente: <?php if($crit==='maximax'): ?>max_j(p) = <?= number_format($mx,2) ?><?php elseif($crit==='maximin'): ?>min_j(p) = <?= number_format($mn,2) ?><?php elseif($crit==='laplace'): ?>(1/s)·Σ_j p = <?= number_format($av,2) ?><?php else: ?>α·max + (1−α)·min = <?= number_format($hz,2) ?><?php endif; ?> frente a las demás opciones, resultando el mayor.</div>
                </div>
                <?php $rows=$leftData['payoffs']; $ranges=[]; $mins=[]; $maxs=[]; for($i=0;$i<count($rows);$i++){ $mx=max($rows[$i]); $mn=min($rows[$i]); $ranges[$i]=$mx-$mn; $maxs[$i]=$mx; $mins[$i]=$mn; } $sorted=$ranges; sort($sorted); $medianRange=$sorted[(int)floor((count($sorted)-1)/2)]; $optIdx=$optimal; $optRange=$ranges[$optIdx]; $alphaSuggestion = $optRange>$medianRange ? '0.2–0.4' : '0.6–0.8'; ?>
                <div class="notice">Recomendación sobre α: para la Opción <?= chr(65+$optimal) ?>, máximo = <?= number_format($maxs[$optIdx],2) ?>, mínimo = <?= number_format($mins[$optIdx],2) ?>, rango = <?= number_format($optRange,2) ?>. Comparado con la mediana de rangos (<?= number_format($medianRange,2) ?>), se sugiere α en <?= $alphaSuggestion ?>: valores menores priorizan cautela (peor caso), valores mayores priorizan optimismo (mejor caso).</div>
                <?php $optRow=$leftData['payoffs'][$optimal]; $stateMaxIdx=0; $stateMinIdx=0; $maxValRow=$optRow[0]; $minValRow=$optRow[0]; for($j=0;$j<count($optRow);$j++){ if($optRow[$j]>$maxValRow){ $maxValRow=$optRow[$j]; $stateMaxIdx=$j; } if($optRow[$j]<$minValRow){ $minValRow=$optRow[$j]; $stateMinIdx=$j; } } ?>
                <h3>Recomendación de estado y opción</h3>
                <table class="list">
                    <thead><tr><th>Criterio</th><th>Opción recomendada</th><th>Estado clave</th><th>Pago en estado</th><th>Motivo</th></tr></thead>
                    <tbody>
                        <?php if($crit==='maximax'): ?>
                        <tr><td>Maximax</td><td>Opción <?= chr(65+$optimal) ?></td><td>Estado <?= $stateMaxIdx+1 ?></td><td><?= number_format($maxValRow,2) ?></td><td>Se elige el mejor pago posible (máximo).</td></tr>
                        <?php elseif($crit==='maximin'): ?>
                        <tr><td>Maximin</td><td>Opción <?= chr(65+$optimal) ?></td><td>Estado <?= $stateMinIdx+1 ?></td><td><?= number_format($minValRow,2) ?></td><td>Se elige el mayor de los mínimos (peor caso).</td></tr>
                        <?php elseif($crit==='laplace'): $avgRow=array_sum($optRow)/count($optRow); ?>
                        <tr><td>Laplace</td><td>Opción <?= chr(65+$optimal) ?></td><td>—</td><td><?= number_format($avgRow,2) ?></td><td>Promedio equiprobable de estados; no depende de un estado puntual.</td></tr>
                        <?php else: $alphaUsed=$alpha!==null?$alpha:0.5; $hzRow=$alphaUsed*$maxValRow+(1-$alphaUsed)*$minValRow; ?>
                        <tr><td>Hurwicz</td><td>Opción <?= chr(65+$optimal) ?></td><td>Mejor: Estado <?= $stateMaxIdx+1 ?>; Peor: Estado <?= $stateMinIdx+1 ?></td><td><?= number_format($hzRow,2) ?></td><td>Se pondera mejor y peor con α=<?= number_format($alphaUsed,2) ?>.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
                <?php $alphaUsed = $alpha!==null ? $alpha : 0.5; ?>
                <h3>Fórmulas y por qué</h3>
                <div class="notice">
                    <div>Maximax: seleccionar la opción que maximiza su mejor resultado. Fórmula: elegir i con mayor valor de max_j(p_{i,j}).</div>
                    <div>Maximin: seleccionar la opción que maximiza su peor resultado. Fórmula: elegir i con mayor valor de min_j(p_{i,j}).</div>
                    <div>Laplace: promediar resultados suponiendo estados equiprobables. Fórmula: elegir i con mayor (1/s)·Σ_j p_{i,j}.</div>
                    <div>Hurwicz: ponderar mejor y peor con coeficiente de optimismo α=<?= number_format($alphaUsed,2) ?>. Fórmula: elegir i con mayor α·max_j(p_{i,j}) + (1−α)·min_j(p_{i,j}).</div>
                </div>
                <?php $critList=['maximax'=>'Maximax','maximin'=>'Maximin','laplace'=>'Laplace','hurwicz'=>'Hurwicz']; $rows=$scores; $cmpRows=[]; foreach($critList as $ck=>$cn){ $vals=$rows[$ck]; $bestVal=max($vals); $ties=[]; for($ii=0;$ii<count($vals);$ii++){ if (abs($vals[$ii]-$bestVal)<1e-9) $ties[]='Opción '.chr(65+$ii); } $cmpRows[]=['name'=>$cn,'best'=>$ties,'val'=>$bestVal]; } ?>
                <h3>Comparativa de criterios</h3>
                <table class="list">
                    <thead><tr><th>Criterio</th><th>Mejor decisión</th><th>Puntaje</th></tr></thead>
                    <tbody>
                        <?php foreach($cmpRows as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['name']) ?></td>
                            <td><?= count($r['best'])>1 ? ('Empate: '.implode(', ',$r['best'])) : $r['best'][0] ?></td>
                            <td><?= number_format($r['val'],2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <h3>Descomposición por opción</h3>
                <table class="list">
                    <thead><tr><th>Opción</th><th>Máximo</th><th>Mínimo</th><th>Promedio</th><th>Hurwicz (α=<?= number_format($alphaUsed,2) ?>)</th></tr></thead>
                    <tbody>
                        <?php for ($i=0;$i<count($scores['maximax']);$i++): ?>
                        <tr>
                            <td>Opción <?= chr(65+$i) ?></td>
                            <td><?= number_format($scores['maximax'][$i],2) ?></td>
                            <td><?= number_format($scores['maximin'][$i],2) ?></td>
                            <td><?= number_format($scores['laplace'][$i],2) ?></td>
                            <td><?= number_format($scores['hurwicz'][$i],2) ?></td>
                        </tr>
                        <?php endfor; ?>
                    </tbody>
                </table>
                <div class="controls"><button type="button" class="btn" onclick="openGraph()">Mostrar gráfico</button></div>
            <?php else: ?>
                <div class="notice">Ingresa datos a la izquierda para ver resultados.</div>
            <?php endif; ?>
        <?php endif; ?>
        <?php if ($leftData): ?>
            <script>var leftDataJS = <?= json_encode($leftData) ?>;</script>
        <?php endif; ?>
    </section>
</main><?php else: ?><main class="single">
    <section class="left">
        <h2><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-list"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3" y2="6"></line><line x1="3" y1="12" x2="3" y2="12"></line><line x1="3" y1="18" x2="3" y2="18"></line></svg></span> Registro</h2>
        <form class="form" method="get" action="dashboard.php">
            <input type="hidden" name="section" value="<?= htmlspecialchars($section) ?>">
            <?php if ($section==='transport'): ?><input type="hidden" name="method" value="<?= htmlspecialchars($method) ?>"><?php else: ?><input type="hidden" name="criterion" value="<?= htmlspecialchars($criterion) ?>"><?php endif; ?>
            <label><?= $section==='transport' ? 'Filtrar por método' : 'Filtrar por criterio' ?></label>
            <select name="filter">
                <option value="">Todos</option>
                <?php if ($section==='transport'): foreach(['noroeste'=>'Noroeste','costo_minimo'=>'Costo mínimo','vogel'=>'Vogel'] as $k=>$v): ?>
                    <option value="<?= $k ?>"<?= ($filter===$k)?' selected':'' ?>><?= $v ?></option>
                <?php endforeach; else: foreach(['maximax'=>'Maximax','maximin'=>'Maximin','laplace'=>'Laplace','hurwicz'=>'Hurwicz'] as $k=>$v): ?>
                    <option value="<?= $k ?>"<?= ($filter===$k)?' selected':'' ?>><?= $v ?></option>
                <?php endforeach; endif; ?>
            </select>
            <input type="hidden" name="view" value="registro">
            <button type="submit">Aplicar</button>
        </form>
        <table class="list">
            <thead><tr><th>ID</th><th><?= $section==='transport' ? 'Método' : 'Criterio' ?></th><th>Fecha</th><th>Acciones</th></tr></thead>
            <tbody>
            <?php foreach ($ops as $op): ?>
                <tr>
                    <td><?= (int)$op['id'] ?></td>
                    <td><?= htmlspecialchars($section==='transport' ? $op['method'] : $op['criterion']) ?></td>
                    <td><?= htmlspecialchars($op['created_at']) ?></td>
                    <td>
                        <?php if ($section==='transport'): ?>
                            <a class="btn" href="dashboard.php?section=transport&method=<?= urlencode($op['method']) ?>&edit_id=<?= (int)$op['id'] ?>">Editar</a>
                            <a class="btn danger" href="dashboard.php?section=transport&method=<?= htmlspecialchars($method) ?>&delete_id=<?= (int)$op['id'] ?>" onclick="return confirm('¿Eliminar?')">Borrar</a>
                        <?php else: ?>
                            <a class="btn" href="dashboard.php?section=decisions&criterion=<?= urlencode($op['criterion']) ?>&edit_id=<?= (int)$op['id'] ?>">Editar</a>
                            <a class="btn danger" href="dashboard.php?section=decisions&criterion=<?= htmlspecialchars($criterion) ?>&delete_id=<?= (int)$op['id'] ?>" onclick="return confirm('¿Eliminar?')">Borrar</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if (isset($_GET['delete_id'])) { $id=(int)$_GET['delete_id']; if ($section==='transport') { db_transport_delete($pdo,$id); header('Location: /dashboard.php?section=transport&view=registro'); } else { db_decision_delete($pdo,$id); header('Location: /dashboard.php?section=decisions&view=registro&criterion='.$criterion); } exit; } ?>
        <div class="reports">
            <h3>Reportes</h3>
            <div class="cards">
                <?php foreach($section==='transport' ? ['noroeste'=>'Noroeste','costo_minimo'=>'Costo mínimo','vogel'=>'Vogel'] : ['maximax'=>'Maximax','maximin'=>'Maximin','laplace'=>'Laplace','hurwicz'=>'Hurwicz'] as $k=>$v): ?>
                    <div class="card">
                        <div><?= $v ?></div>
                        <div class="stat"><?= (int)(
                            $section==='transport' ? count(db_transport_list($pdo,$k)) : count(db_decision_list($pdo,$k))
                        ) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main><?php endif; ?>
<?php else: ?>
<main class="single">
    <section class="left">
        <h2>Bienvenido</h2>
        <div class="controls compact" style="margin-top:8px">
            <a class="btn" href="dashboard.php?section=transport"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-truck"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg></span><span class="text">Transporte</span></a>
            <a class="btn" href="dashboard.php?section=decisions&criterion=hurwicz"><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-target"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg></span><span class="text">Decisiones</span></a>
        </div>
        <div class="notice" style="margin-top:12px">Usa el menú izquierdo para acceder a los métodos y ejemplos. El diseño compacto prioriza acciones y resultados.</div>
        <div class="tutorial">
            <h3><span class="icon"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-book-open"><path d="M2 7v13a2 2 0 0 0 2 2h6"></path><path d="M22 7v13a2 2 0 0 1-2 2h-6"></path><path d="M2 7a2 2 0 0 1 2-2h6"></path><path d="M22 7a2 2 0 0 0-2-2h-6"></path></svg></span> Tutorial rápido</h3>
            <div class="cards row">
                <div class="card tut-card" id="tut-transport">
                    <div class="tut-head">
                        <span class="icon pulse"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-truck"><rect x="1" y="3" width="15" height="13"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg></span>
                        <div class="tut-title">Cuándo usar Transporte</div>
                    </div>
                    <div class="tut-body">
                        <div>Distribuye productos desde varios orígenes hacia varios destinos minimizando costo. Útil para logística, inventario y rutas.</div>
                        <div class="mini-example">
                            <div class="matrix-title">Costos por envío (COP)</div>
                            <table class="list" style="margin-top:6px"><thead><tr><th></th><th>Barrio 1</th><th>Barrio 2</th><th>Barrio 3</th></tr></thead><tbody>
                                <tr><td><strong>Bodega 1</strong></td><td>COP $25.000</td><td>COP $3.500</td><td>COP $4.200</td></tr>
                                <tr><td><strong>Bodega 2</strong></td><td>COP $18.000</td><td>COP $22.000</td><td>COP $19.500</td></tr>
                                <tr><td><strong>Bodega 3</strong></td><td>COP $2.800</td><td>COP $5.000</td><td>COP $24.000</td></tr>
                            </tbody></table>
                            <div class="notice" style="margin-top:6px">Oferta: 15, 25, 20 cajas · Demanda: 20, 15, 25 cajas · Total: 60 cajas.</div>
                        </div>
                        <div class="analogy">Imagina 3 cocinas y 3 barrios. Cada cuadrito de la tabla es el precio de enviar una caja. La idea es gastar menos: por eso conviene elegir los caminos baratos y repartir lo que necesita cada barrio. Pulsa “Probar Transporte” para cargar estos datos, comparar opciones y ver el plan recomendado en el gráfico.</div>
                        <div class="tut-actions"><a class="btn" href="dashboard.php?section=transport&example=e1&from=tutorial">Probar Transporte</a><button type="button" class="btn ghost" onclick="openExample('transport')">Ver ejemplo</button></div>
                        <div class="tut-detail">
                            <div class="step">1. Ingresa costos, oferta y demanda.</div>
                            <div class="step">2. Calcula y compara métodos; mira “Ruta recomendada”.</div>
                            <div class="step">3. Usa la tabla de recomendaciones para priorizar envíos.</div>
                        </div>
                    </div>
                </div>
                <div class="card tut-card" id="tut-decisions">
                    <div class="tut-head">
                        <span class="icon pulse"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="feather feather-target"><circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle></svg></span>
                        <div class="tut-title">Cuándo usar Decisiones</div>
                    </div>
                    <div class="tut-body">
                        <div>Elige entre opciones con distintos escenarios. Útil para lanzamientos, inversiones o selección de proveedor.</div>
                        <div class="mini-example">
                            <div class="bullet">Ejemplo: 3 opciones × 3 escenarios. La vista te indica la mejor opción según el criterio y te explica por qué (optimista, conservador, promedio o balance con α).</div>
                        </div>
                        <div class="analogy">Analogía (para entenderlo fácil): filas=proyectos y columnas=escenarios (ingresos altos, medios y bajos). Cada número es dinero en COP que podrías ganar. Maximin protege el peor caso, Maximax busca el mejor posible, Laplace toma el promedio, y Hurwicz mezcla optimismo y prudencia con α. Mostramos la opción con mayor puntaje según el criterio y explicamos por qué.</div>
                        <div class="tut-actions"><a class="btn" href="dashboard.php?section=decisions&criterion=hurwicz&dex=dcop&from=tutorial">Probar Decisiones</a><button type="button" class="btn ghost" onclick="openExample('decisions')">Ver ejemplo</button></div>
                        <div class="tut-detail">
                            <div class="step">1. Ingresa la matriz de pagos.</div>
                            <div class="step">2. Calcula y revisa la opción destacada.</div>
                            <div class="step">3. Cambia criterio o α para ver cómo varía la elección.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</main>
<?php endif; ?>
<div id="graphModal" class="modal"><div class="modal-content"><div class="modal-header"><div>Gráfico</div><button class="modal-close" onclick="closeGraph()">✕</button></div><canvas id="modalChart" height="160"></canvas><div id="modalSummary" class="notice" style="margin-top:8px"></div><div id="modalPlan" style="margin-top:10px"></div></div></div>
<div id="exampleModal" class="modal"><div class="modal-content"><div class="modal-header"><div>Ejemplo práctico</div><button class="modal-close" onclick="closeExample()">✕</button></div><div id="exampleContent" style="max-height:60vh;overflow:auto"></div></div></div>
<style>
.best-highlight{background:#e6ffec; box-shadow:0 0 0 2px #22c55e inset; border-radius:4px}
@keyframes pulseHL{0%{box-shadow:0 0 0 2px rgba(34,197,94,1) inset}50%{box-shadow:0 0 0 2px rgba(34,197,94,0) inset}100%{box-shadow:0 0 0 2px rgba(34,197,94,1) inset}}
.pulse{animation:pulseHL 1.5s ease-in-out infinite}
.tutorial{margin-top:12px}
.tut-card{transition:all .25s ease;border:1px solid #e5e7eb;border-radius:10px;padding:12px}
.tut-card.open{box-shadow:0 8px 20px rgba(0,0,0,.08);transform:scale(1.01)}
.tut-head{display:flex;gap:8px;align-items:center}
.tut-title{font-weight:600}
.tut-body{margin-top:8px}
.mini-example{opacity:.9;margin:6px 0}
.bullet{margin:4px 0}
.tut-actions{display:flex;gap:8px;margin-top:8px}
.tut-detail{display:none;margin-top:8px}
.tut-card.open .tut-detail{display:block;animation:fadeIn .25s ease}
@keyframes fadeIn{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
.btn.ghost{background:#f3f4f6;color:#111827}
.hl-green{background:#e6ffec}
.hl-red{background:#fee2e2}
.hl-amber{background:#fffbeb}
.badge{display:inline-block;padding:2px 6px;border-radius:6px;font-size:.85em;margin-left:6px}
.badge-green{background:#22c55e;color:#fff}
.badge-red{background:#ef4444;color:#fff}
.badge-amber{background:#f59e0b;color:#111827}
.modal{position:fixed;inset:0;display:none;align-items:center;justify-content:center;background:rgba(0,0,0,.4);z-index:50}
.modal.open{display:flex}
.modal .modal-content{background:#fff;border-radius:10px;min-width:320px;max-width:860px;box-shadow:0 12px 32px rgba(0,0,0,.2)}
.modal .modal-header{display:flex;align-items:center;justify-content:space-between;padding:10px 12px;border-bottom:1px solid #e5e7eb;font-weight:600}
.modal .modal-close{background:#f9fafb;border:1px solid #e5e7eb;border-radius:6px;padding:4px 8px}
.modal .modal-body{padding:12px}
</style>
<script>
var hb=document.querySelector('.hamburger');
if(hb){hb.addEventListener('click',function(){var id=hb.getAttribute('data-target');var el=document.getElementById(id);el.classList.toggle('open');});}
document.addEventListener('click',function(e){var inside=e.target.closest('.mobile-panel');var trigger=e.target.closest('.hamburger');if(!inside && !trigger){var el=document.getElementById('mobile-panel');if(el)el.classList.remove('open');}});
function toggleTut(id){var el=document.getElementById(id);if(el){el.classList.toggle('open');}}
function openExample(type){var m=document.getElementById('exampleModal');var c=document.getElementById('exampleContent');var html='';if(type==='transport'){html+=
  '<div class="notice">Ejemplo con COP: 3 orígenes × 3 destinos; oferta=[15,25,20] cajas; demanda=[20,15,25] cajas. Costos unitarios:</div>'+
  '<table class="list" style="margin-top:6px"><thead><tr><th></th><th>Barrio 1</th><th>Barrio 2</th><th>Barrio 3</th></tr></thead><tbody>'+
  '<tr><td><strong>Bodega 1</strong></td><td>COP $25.000</td><td>COP $3.500</td><td>COP $4.200</td></tr>'+
  '<tr><td><strong>Bodega 2</strong></td><td>COP $18.000</td><td>COP $22.000</td><td>COP $19.500</td></tr>'+
  '<tr><td><strong>Bodega 3</strong></td><td>COP $2.800</td><td>COP $5.000</td><td>COP $24.000</td></tr>'+
  '</tbody></table>'+
  '<div class="notice" style="margin-top:6px">Total a transportar: 60 cajas (oferta y demanda balanceadas en total, pero desiguales por nodo). La ruta “escalera” de Noroeste cae en celdas caras; los métodos Costo mínimo y Vogel aprovechan celdas baratas.</div>'+
  '<table class="list" style="margin-top:10px"><thead><tr><th>Método</th><th>Costo total</th><th>Detalle</th></tr></thead><tbody>'+
  '<tr class="hl-red"><td>Esquina Noroeste <span class="badge badge-red">Más caro</span></td><td>COP $1.372.500</td><td>Secuencia escalera: (1,1)=15; (2,1)=5; (2,2)=15; (2,3)=5; (3,3)=20. Todas celdas caras.</td></tr>'+
  '<tr class="hl-green"><td>Costo mínimo <span class="badge badge-green">Menor costo</span></td><td>COP $596.000</td><td>Captura baratas: (3,1)=20 a $2.800; (1,2)=15 a $3.500; (2,3)=25 a $19.500.</td></tr>'+
  '<tr class="hl-amber"><td>Vogel <span class="badge badge-amber">Intermedio</span></td><td>COP $617.000</td><td>Equilibra penalidades: (1,3)=15; (3,2)=15; (3,1)=5; (2,1)=15; (2,3)=10.</td></tr>'+
  '</tbody></table>'+
  '<div class="notice" style="margin-top:8px">Interpretación: Noroeste es el peor por la escalera en celdas caras. Costo mínimo y Vogel son significativamente mejores; aquí Costo mínimo queda levemente por debajo de Vogel. Pulsa “Probar Transporte” para cargar estos datos y ver la comparación automática con las asignaciones y el gráfico.</div>';
} else {
  html+=
  '<div class="notice">Ejemplo realista en COP: 3 proyectos × 3 escenarios (Ingresos altos, medios y bajos). Pagos estimados en pesos colombianos:</div>'+
  '<table class="list" style="margin-top:6px"><thead><tr><th></th><th>Ingresos altos</th><th>Ingresos medios</th><th>Ingresos bajos</th></tr></thead><tbody>'+
  '<tr><td><strong>Proyecto A</strong></td><td>COP $1.200.000.000</td><td>COP $800.000.000</td><td>COP $350.000.000</td></tr>'+
  '<tr><td><strong>Proyecto B</strong></td><td>COP $900.000.000</td><td>COP $700.000.000</td><td>COP $500.000.000</td></tr>'+
  '<tr><td><strong>Proyecto C</strong></td><td>COP $1.000.000.000</td><td>COP $780.000.000</td><td>COP $150.000.000</td></tr>'+
  '</tbody></table>'+
  '<table class="list" style="margin-top:10px"><thead><tr><th>Criterio</th><th>Proyecto A</th><th>Proyecto B</th><th>Proyecto C</th><th>Mejor</th></tr></thead><tbody>'+
  '<tr><td>Maximax</td><td>COP $1.200.000.000</td><td>COP $900.000.000</td><td>COP $1.000.000.000</td><td class="hl-green">Proyecto A</td></tr>'+
  '<tr><td>Maximin</td><td>COP $350.000.000</td><td>COP $500.000.000</td><td>COP $150.000.000</td><td class="hl-green">Proyecto B</td></tr>'+
  '<tr><td>Laplace</td><td>COP $783.333.333</td><td>COP $700.000.000</td><td>COP $643.333.333</td><td class="hl-green">Proyecto A</td></tr>'+
  '<tr><td>Hurwicz (α=0,6)</td><td>COP $860.000.000</td><td>COP $740.000.000</td><td>COP $660.000.000</td><td class="hl-green">Proyecto A</td></tr>'+
  '</tbody></table>'+
  '<div class="notice" style="margin-top:8px">Interpretación simple: Imagina 3 maneras de ganar dinero (A, B, C) y 3 tipos de día: muchos compradores (ingresos altos), normales (ingresos medios) y pocos compradores (ingresos bajos). Cada número dice cuánta plata podrías ganar. Maximax elige la que podría ganar más en el mejor día (muy optimista). Maximin elige la que gana más en el peor día (cuida el bolsillo). Laplace calcula el promedio de los tres días (equilibrado). Hurwicz mezcla el mejor día y el promedio según tu α (qué tan optimista eres). Por eso aquí Maximin favorece B (mejor peor día) y Maximax/Laplace/Hurwicz favorecen A (más potencial y buen promedio).</div>';
}
c.innerHTML=html;m.classList.add('open');}
function closeExample(){var m=document.getElementById('exampleModal');m.classList.remove('open');}
document.getElementById('exampleModal').addEventListener('click',function(e){if(e.target.id==='exampleModal') closeExample();});
function delTransportRow(btn){var tr=btn.closest('tr');var tbl=document.getElementById('costsTbl');var rows=Array.from(tbl.querySelectorAll('tbody tr'));var idx=rows.indexOf(tr);tr.remove();var sRow=document.getElementById('supplyRow');if(sRow){var sCells=Array.from(sRow.children);if(sCells[idx]) sCells[idx].remove();}var newRows=Array.from(tbl.querySelectorAll('tbody tr'));newRows.forEach(function(r,i){var inputs=r.querySelectorAll('input[name^="costs["]');inputs.forEach(function(inp){var m=inp.name.match(/^costs\[(\d+)\]\[(\d+)\]$/);if(m){inp.name='costs['+i+']['+m[2]+']';}});var label=r.querySelector('td:first-child');if(label) label.textContent='Origen '+(i+1);});var nInput=document.querySelector('input[name="n"]');if(nInput) nInput.value=newRows.length;var sInputs=document.querySelectorAll('input[name^="supply["]');sInputs.forEach(function(inp,i){inp.name='supply['+i+']';});}
function delDecisionRow(btn){var tr=btn.closest('tr');var tbl=document.getElementById('payoffsTbl');var rows=Array.from(tbl.querySelectorAll('tbody tr'));var idx=rows.indexOf(tr);tr.remove();var newRows=Array.from(tbl.querySelectorAll('tbody tr'));newRows.forEach(function(r,i){var inputs=r.querySelectorAll('input[name^="payoffs["]');inputs.forEach(function(inp){var m=inp.name.match(/^payoffs\[(\d+)\]\[(\d+)\]$/);if(m){inp.name='payoffs['+i+']['+m[2]+']';}});var label=r.querySelector('td:first-child');if(label) label.textContent='Opción '+String.fromCharCode(65+i);});var aInput=document.querySelector('input[name="a"]');if(aInput) aInput.value=newRows.length;}
document.querySelectorAll('.sidebar-title.toggle').forEach(function(el){el.addEventListener('click',function(){var t=document.getElementById(el.getAttribute('data-target'));t.classList.toggle('open');el.classList.toggle('expanded');});});
var ct=document.querySelector('.collapse-toggle'); if(ct){ ct.addEventListener('click', function(){ var sb=document.getElementById('sidebar'); sb.classList.toggle('collapsed'); var mains=document.querySelectorAll('.split, .single'); mains.forEach(function(m){ m.style.marginLeft = sb.classList.contains('collapsed') ? '80px' : '240px'; }); }); }
function adjustLayout(){var sb=document.getElementById('sidebar');var mains=document.querySelectorAll('.split, .single');var mobile=window.innerWidth<768;if(sb){if(mobile){sb.classList.add('collapsed');mains.forEach(function(m){m.style.marginLeft='0px';});}else{mains.forEach(function(m){m.style.marginLeft = sb.classList.contains('collapsed') ? '80px' : '240px';});}}}
window.addEventListener('load',adjustLayout);
window.addEventListener('resize',adjustLayout);

var modalChart=null;
function openGraph(){var m=document.getElementById('graphModal');var c=document.getElementById('modalChart');var s=document.getElementById('modalSummary');var p=document.getElementById('modalPlan');var hd=m.querySelector('.modal-header div');if(!window.leftDataJS){s.textContent='No hay datos disponibles';p.innerHTML='';m.classList.add('open');return;}if(modalChart){try{modalChart.destroy();}catch(e){}}
var cfg=null;var summary='';
var cur=(leftDataJS.currency||(leftDataJS.comparison3&&leftDataJS.comparison3.currency)||'COP');
var locales={COP:'es-CO',USD:'en-US',MXN:'es-MX',EUR:'de-DE'};var symbols={COP:'$',USD:'$ ',MXN:'$ ',EUR:'€ '};
var fmtMoney=function(v){var num=Math.round(Number(v)||0);var loc=locales[cur]||'es-CO';var sym=symbols[cur]||'$';try{return sym+new Intl.NumberFormat(loc).format(num);}catch(_){return sym+String(num);} };
var valueLabelsPlugin={afterDatasetsDraw:function(chart){var ctx=chart.ctx;ctx.save();chart.data.datasets.forEach(function(ds,di){var meta=chart.getDatasetMeta(di);meta.data.forEach(function(el,i){var val=ds.data[i];if(val==null) return;var pos=el.tooltipPosition();ctx.textAlign='center';ctx.textBaseline='bottom';ctx.fillStyle='#111';ctx.font='12px sans-serif';ctx.fillText(fmtMoney(val),pos.x,pos.y-6);});});ctx.restore();}};
var buildPlan=function(alloc,costs,methodLabel,dummy){var n=alloc.length;var m=alloc[0].length;var rows=[];var total=0;var bCosts=[];for(var i=0;i<n;i++){var row=[];for(var j=0;j<m;j++){var base=(costs && costs[i] && typeof costs[i][j]!=='undefined')?Number(costs[i][j]||0):0;row.push(base);}bCosts.push(row);}for(var i2=0;i2<n;i2++){for(var j2=0;j2<m;j2++){var x=Number(alloc[i2][j2]||0);if(x>0){var cu=Number(bCosts[i2][j2]||0);var sub=x*cu;total+=sub;rows.push('<tr><td>Bodega '+(i2+1)+'</td><td>Barrio '+(j2+1)+'</td><td>'+(x.toFixed(0))+'</td><td>'+fmtMoney(cu)+'</td><td>'+fmtMoney(sub)+'</td></tr>');}}}
var html='<div class="matrix-title">Plan de Distribución Sugerido ('+methodLabel+')</div>'+
'<table class="list" style="margin-top:6px"><thead><tr><th>Desde (Origen)</th><th>Hacia (Destino)</th><th>Cantidad</th><th>Costo unitario</th><th>Subtotal</th></tr></thead><tbody>'+rows.join('')+'<tr><td colspan="4"><strong>TOTAL</strong></td><td><strong>'+fmtMoney(total)+'</strong></td></tr></tbody></table>';
return html;};
if(leftDataJS.type==='transport'){
  var caseName=(leftDataJS.name?leftDataJS.name:((leftDataJS.comparison3&&leftDataJS.comparison3.name)?leftDataJS.comparison3.name:null));
  if(hd){hd.textContent=caseName?('Gráfico — '+caseName):'Gráfico';}
  if(leftDataJS.res){var alloc=leftDataJS.res.allocation;var labels=alloc.map(function(_,i){return 'Origen '+(i+1)});var datasets=alloc[0].map(function(_,j){return {label:'Destino '+(j+1),data:alloc.map(function(row){return row[j]}),backgroundColor:'rgba(37,99,235,0.35)'};});cfg={type:'bar',data:{labels:labels,datasets:datasets},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return fmtMoney(v);}}}}}};summary='Costo total: '+fmtMoney(leftDataJS.res.total_cost);p.innerHTML='';
  } else if(leftDataJS.comparison_dyn){var methods=leftDataJS.comparison_dyn.methods;var labs=[];var vals=[];Object.keys(methods).forEach(function(k){labs.push(k);vals.push(methods[k].total_cost);});var best=Math.min.apply(null,vals);var worst=Math.max.apply(null,vals);var colors=vals.map(function(v){if(Math.abs(v-best)<1e-9){return '#22c55e';}else if(Math.abs(v-worst)<1e-9){return '#ef4444';}return '#f59e0b';});var borders=vals.map(function(v){return Math.abs(v-best)<1e-9 ? '#16a34a' : 'transparent'});var widths=vals.map(function(v){return Math.abs(v-best)<1e-9 ? 3 : 0});cfg={type:'bar',data:{labels:labs,datasets:[{label:'Costo total',data:vals,backgroundColor:colors,borderColor:borders,borderWidth:widths}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return fmtMoney(v);}}}}}};var idxs=[];vals.forEach(function(v,i){if(Math.abs(v-best)<1e-9) idxs.push(i);});var worstIdx=vals.indexOf(worst);var bestIdx=idxs[0];if(idxs.length>1){summary='⚠️ Empate: '+idxs.map(function(i){return labs[i];}).join(' y ')+' con costo '+fmtMoney(best)+'.';}else{summary='🏆 Ganador: '+labs[bestIdx]+' ('+fmtMoney(best)+') Ahorro de '+fmtMoney(worst-best)+' vs. la peor opción.';}if(leftDataJS.comparison_dyn.costs){var tag=labs[bestIdx];var alloc=methods[tag].allocation;var costs=leftDataJS.comparison_dyn.costs;var dummy=methods[tag].balanced_dummy;var htmlWin=buildPlan(alloc,costs,tag,dummy);var others='';Object.keys(methods).forEach(function(k){if(k!==tag){others+=buildPlan(methods[k].allocation,costs,k,methods[k].balanced_dummy);} });var toggle='<div class="controls" style="margin-top:8px"><button type="button" class="btn" id="toggleOthers">▸ Mostrar otros planes</button></div>';var cont='<div id="otherPlans" style="display:none;margin-top:8px">'+others+'</div>';p.innerHTML=htmlWin+toggle+cont;setTimeout(function(){var btn=document.getElementById('toggleOthers');var div=document.getElementById('otherPlans');if(btn&&div){btn.addEventListener('click',function(){var open=div.style.display!=='none';div.style.display=open?'none':'block';btn.textContent=open?'▸ Mostrar otros planes':'▾ Ocultar otros planes';});}},0);} else {p.innerHTML='';}
  } else if(leftDataJS.comparison3){var vals=[leftDataJS.comparison3.nw.total_cost,leftDataJS.comparison3.lc.total_cost,leftDataJS.comparison3.vg.total_cost];var labs=['Noroeste','Costo mínimo','Vogel'];var best=Math.min.apply(null,vals);var worst=Math.max.apply(null,vals);var colors=vals.map(function(v){if(Math.abs(v-best)<1e-9){return '#22c55e';}else if(Math.abs(v-worst)<1e-9){return '#ef4444';}return '#f59e0b';});var borders=vals.map(function(v){return Math.abs(v-best)<1e-9 ? '#16a34a' : 'transparent'});var widths=vals.map(function(v){return Math.abs(v-best)<1e-9 ? 3 : 0});cfg={type:'bar',data:{labels:labs,datasets:[{label:'Costo total',data:vals,backgroundColor:colors,borderColor:borders,borderWidth:widths}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true,ticks:{callback:function(v){return fmtMoney(v);}}}}}};var idxs=[];vals.forEach(function(v,i){if(Math.abs(v-best)<1e-9) idxs.push(i);});var bestIdx=idxs[0];var worstIdx=vals.indexOf(worst);if(idxs.length>1){summary='⚠️ Empate: '+idxs.map(function(i){return labs[i];}).join(' y ')+' con costo '+fmtMoney(best)+'.';}else{summary='🏆 Ganador: '+labs[bestIdx]+' ('+fmtMoney(best)+') Ahorro de '+fmtMoney(worst-best)+' vs. la peor opción.';}var tag=['nw','lc','vg'][bestIdx];var alloc=leftDataJS.comparison3[tag].allocation;var costs=leftDataJS.comparison3.costs;var dummy=leftDataJS.comparison3[tag].balanced_dummy;var htmlWin=buildPlan(alloc,costs,labs[bestIdx],dummy);var others='';['nw','lc','vg'].forEach(function(code,idx){if(idx!==bestIdx){others+=buildPlan(leftDataJS.comparison3[code].allocation,costs,labs[idx],leftDataJS.comparison3[code].balanced_dummy);} });var toggle='<div class="controls" style="margin-top:8px"><button type="button" class="btn" id="toggleOthers">▸ Mostrar otros planes</button></div>';var cont='<div id="otherPlans" style="display:none;margin-top:8px">'+others+'</div>';p.innerHTML=htmlWin+toggle+cont;setTimeout(function(){var btn=document.getElementById('toggleOthers');var div=document.getElementById('otherPlans');if(btn&&div){btn.addEventListener('click',function(){var open=div.style.display!=='none';div.style.display=open?'none':'block';btn.textContent=open?'▸ Mostrar otros planes':'▾ Ocultar otros planes';});}},0);
  }
} else if(leftDataJS.type==='decisions'){var crit=leftDataJS.criterion;var scores=leftDataJS.scores[crit];var labs=[];var vals=[];for(var i=0;i<scores.length;i++){labs.push('Opción '+String.fromCharCode(65+i));vals.push(scores[i]);}
  var best=Math.max.apply(null,vals);var worst=Math.min.apply(null,vals);var colors=vals.map(function(v){if(Math.abs(v-best)<1e-9){return '#22c55e';}else if(Math.abs(v-worst)<1e-9){return '#ef4444';}return '#f59e0b';});var idxs=[];vals.forEach(function(v,i){if(Math.abs(v-best)<1e-9) idxs.push(i);});cfg={type:'bar',data:{labels:labs,datasets:[{label:'Puntaje '+String(crit).toUpperCase(),data:vals,backgroundColor:colors}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}};summary=(idxs.length>1?('Empate: '+idxs.map(function(i){return labs[i]}).join(', ')+' con puntaje '+best.toFixed(2)):('Mejor decisión: '+labs[idxs[0]]+' con puntaje '+best.toFixed(2)))+' — verde=mayor puntaje (más favorable según el criterio), rojo=menor puntaje (menos favorable), naranja=intermedio. Barras más altas ⇒ mejor según el criterio activo.';p.innerHTML='';}
if(cfg){cfg.plugins=(cfg.plugins||[]).concat([valueLabelsPlugin]);modalChart=new Chart(c,cfg);}s.textContent=summary;m.classList.add('open');}
function closeGraph(){var m=document.getElementById('graphModal');m.classList.remove('open');}
document.getElementById('graphModal').addEventListener('click',function(e){if(e.target.id==='graphModal') closeGraph();});
</script>
</body></html>