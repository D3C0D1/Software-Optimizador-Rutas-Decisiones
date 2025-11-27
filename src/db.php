<?php
function db_connect_and_init(): PDO {
    $host = getenv('DB_HOST') ?: 'localhost';
    $user = getenv('DB_USER') ?: 'root';
    $pass = getenv('DB_PASS') ?: 'mysql';
    $name = getenv('DB_NAME') ?: 'parcial_db';

    $pdo = new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(64) NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS operations (
        id INT AUTO_INCREMENT PRIMARY KEY,
        method VARCHAR(32) NOT NULL,
        matrix_a LONGTEXT NOT NULL,
        matrix_b LONGTEXT NULL,
        result LONGTEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS transport_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        method VARCHAR(32) NOT NULL,
        supply LONGTEXT NOT NULL,
        demand LONGTEXT NOT NULL,
        costs LONGTEXT NOT NULL,
        allocation LONGTEXT NOT NULL,
        steps LONGTEXT NOT NULL,
        total_cost DOUBLE NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $pdo->exec("CREATE TABLE IF NOT EXISTS decision_runs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        criterion VARCHAR(32) NOT NULL,
        payoffs LONGTEXT NOT NULL,
        alpha DOUBLE NULL,
        scores LONGTEXT NOT NULL,
        optimal_action INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $stmt = $pdo->query("SELECT COUNT(*) c FROM users");
    $count = (int)$stmt->fetch()['c'];
    if ($count === 0) {
        $defaultUser = 'admin';
        $defaultPass = 'admin';
        $hash = password_hash($defaultPass, PASSWORD_DEFAULT);
        $ins = $pdo->prepare('INSERT INTO users(username, password_hash) VALUES (?, ?)');
        $ins->execute([$defaultUser, $hash]);
    }
    return $pdo;
}

function db_insert_operation(PDO $pdo, string $method, array $A, ?array $B, array $result): void {
    $stmt = $pdo->prepare('INSERT INTO operations(method,matrix_a,matrix_b,result) VALUES (?,?,?,?)');
    $stmt->execute([$method, json_encode($A), $B ? json_encode($B) : null, json_encode($result)]);
}

function db_update_operation(PDO $pdo, int $id, string $method, array $A, ?array $B, array $result): void {
    $stmt = $pdo->prepare('UPDATE operations SET method=?, matrix_a=?, matrix_b=?, result=? WHERE id=?');
    $stmt->execute([$method, json_encode($A), $B ? json_encode($B) : null, json_encode($result), $id]);
}

function db_delete_operation(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare('DELETE FROM operations WHERE id=?');
    $stmt->execute([$id]);
}

function db_list_operations(PDO $pdo, ?string $method = null): array {
    if ($method) {
        $stmt = $pdo->prepare('SELECT * FROM operations WHERE method=? ORDER BY id DESC');
        $stmt->execute([$method]);
        return $stmt->fetchAll();
    }
    $stmt = $pdo->query('SELECT * FROM operations ORDER BY id DESC');
    return $stmt->fetchAll();
}

function db_get_operation(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM operations WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function db_count_by_method(PDO $pdo, string $method): int {
    $stmt = $pdo->prepare('SELECT COUNT(*) c FROM operations WHERE method=?');
    $stmt->execute([$method]);
    return (int)$stmt->fetch()['c'];
}

function db_get_user(PDO $pdo, string $username): ?array {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username=?');
    $stmt->execute([$username]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function db_transport_insert(PDO $pdo, string $method, array $supply, array $demand, array $costs, array $allocation, array $steps, float $totalCost): void {
    $stmt = $pdo->prepare('INSERT INTO transport_runs(method,supply,demand,costs,allocation,steps,total_cost) VALUES (?,?,?,?,?,?,?)');
    $stmt->execute([$method, json_encode($supply), json_encode($demand), json_encode($costs), json_encode($allocation), json_encode($steps), $totalCost]);
}

function db_transport_update(PDO $pdo, int $id, string $method, array $supply, array $demand, array $costs, array $allocation, array $steps, float $totalCost): void {
    $stmt = $pdo->prepare('UPDATE transport_runs SET method=?, supply=?, demand=?, costs=?, allocation=?, steps=?, total_cost=? WHERE id=?');
    $stmt->execute([$method, json_encode($supply), json_encode($demand), json_encode($costs), json_encode($allocation), json_encode($steps), $totalCost, $id]);
}

function db_transport_delete(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare('DELETE FROM transport_runs WHERE id=?');
    $stmt->execute([$id]);
}

function db_transport_clear_all(PDO $pdo): void {
    $pdo->exec('DELETE FROM transport_runs');
}

function db_transport_list(PDO $pdo, ?string $method = null): array {
    if ($method) { $stmt = $pdo->prepare('SELECT * FROM transport_runs WHERE method=? ORDER BY id DESC'); $stmt->execute([$method]); return $stmt->fetchAll(); }
    $stmt = $pdo->query('SELECT * FROM transport_runs ORDER BY id DESC'); return $stmt->fetchAll();
}

function db_transport_get(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM transport_runs WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function db_decision_insert(PDO $pdo, string $criterion, array $payoffs, ?float $alpha, array $scores, int $optimal): void {
    $stmt = $pdo->prepare('INSERT INTO decision_runs(criterion,payoffs,alpha,scores,optimal_action) VALUES (?,?,?,?,?)');
    $stmt->execute([$criterion, json_encode($payoffs), $alpha, json_encode($scores), $optimal]);
}

function db_decision_update(PDO $pdo, int $id, string $criterion, array $payoffs, ?float $alpha, array $scores, int $optimal): void {
    $stmt = $pdo->prepare('UPDATE decision_runs SET criterion=?, payoffs=?, alpha=?, scores=?, optimal_action=? WHERE id=?');
    $stmt->execute([$criterion, json_encode($payoffs), $alpha, json_encode($scores), $optimal, $id]);
}

function db_decision_delete(PDO $pdo, int $id): void {
    $stmt = $pdo->prepare('DELETE FROM decision_runs WHERE id=?');
    $stmt->execute([$id]);
}

function db_decision_clear_all(PDO $pdo): void {
    $pdo->exec('DELETE FROM decision_runs');
}

function db_decision_list(PDO $pdo, ?string $criterion = null): array {
    if ($criterion) { $stmt = $pdo->prepare('SELECT * FROM decision_runs WHERE criterion=? ORDER BY id DESC'); $stmt->execute([$criterion]); return $stmt->fetchAll(); }
    $stmt = $pdo->query('SELECT * FROM decision_runs ORDER BY id DESC'); return $stmt->fetchAll();
}

function db_decision_get(PDO $pdo, int $id): ?array {
    $stmt = $pdo->prepare('SELECT * FROM decision_runs WHERE id=?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}