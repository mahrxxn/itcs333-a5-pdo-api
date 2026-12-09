<?php
declare(strict_types=1);

/**
 * ITCS333 A5 starter — implement the products CRUD API per README contract.
 * Use db() from src/db.php and PREPARED STATEMENTS for all queries.
 */

header('Content-Type: application/json');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$id = $_GET['id'] ?? null;

if (($method === 'GET' && $id !== null) ||
    $method === 'PUT' || $method === 'DELETE') {

    if (!is_string($id) || !ctype_digit($id)) {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
        exit;
    }
}

// GET
if ($method === 'GET') {

    if ($id === null) {
        $stmt = $pdo->prepare("SELECT * FROM products ORDER BY id");
        $stmt->execute();

        $products = [];

        while ($row = $stmt->fetch()) {
            $products[] = $row;
        }

        http_response_code(200);
        echo json_encode($products);

    } else {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        $product = $stmt->fetch();

        if ($product) {
            http_response_code(200);
            echo json_encode($product);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
        }
    }

    exit;
}

// POST and PUT
if ($method === 'POST' || $method === 'PUT') {

    if ($method === 'PUT') {
        $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
        $stmt->execute([$id]);

        $product = $stmt->fetch();

        if (!$product) {
            http_response_code(404);
            echo json_encode(['error' => 'not found']);
            exit;
        }
    }

    $input = json_decode(file_get_contents('php://input'), true);

    if (!is_array($input)) {
        $input = [];
    }

    $name = $input['name'] ?? '';
    $price = $input['price'] ?? null;
    $stock = 0;

    if (array_key_exists('stock', $input)) {
        $stock = $input['stock'];
    }

    $errors = [];

    if (!is_string($name) || trim($name) === '' ||
        !preg_match('/^.{1,100}$/usD', $name)) {
        $errors['name'] = 'Name must be 1-100 characters';
    }

    if ((!is_int($price) && !is_float($price)) ||
        $price < 0 || !is_finite($price)) {
        $errors['price'] = 'Price must be a non-negative number';
    }

    if (!is_int($stock) || $stock < 0) {
        $errors['stock'] = 'Stock must be a non-negative integer';
    }

    if (!empty($errors)) {
        http_response_code(422);
        echo json_encode([
            'error' => 'validation',
            'fields' => $errors
        ]);
        exit;
    }

    if ($method === 'POST') {
        $stmt = $pdo->prepare(
            "INSERT INTO products (name, price, stock) VALUES (?, ?, ?)"
        );

        $stmt->execute([$name, $price, $stock]);
        $newId = $pdo->lastInsertId();

        http_response_code(201);

        echo json_encode([
            'id' => (int)$newId,
            'name' => $name,
            'price' => $price,
            'stock' => $stock
        ]);

        exit;
    }

    if ($method === 'PUT') {
        $stmt = $pdo->prepare(
            "UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?"
        );

        $stmt->execute([$name, $price, $stock, $id]);

        http_response_code(200);

        echo json_encode([
            'id' => (int)$product['id'],
            'name' => $name,
            'price' => $price,
            'stock' => $stock
        ]);

        exit;
    }
}

// DELETE
if ($method === 'DELETE') {

    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);

    if ($stmt->rowCount() > 0) {
        http_response_code(200);
        echo json_encode(['deleted' => true]);
    } else {
        http_response_code(404);
        echo json_encode(['error' => 'not found']);
    }

    exit;
}

http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
