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

function respond(int $status, array $data): void
{
    http_response_code($status);
    echo json_encode($data);
    exit;
}

function getJsonBody(): array
{
    $body = json_decode(file_get_contents('php://input'), true);

    return is_array($body) ? $body : [];
}

function validateProduct(array $data): array
{
    $fields = [];

    $name = $data['name'] ?? null;
    $price = $data['price'] ?? null;
    $stock = $data['stock'] ?? 0;

    if (!is_string($name) || trim($name) === '') {
        $fields['name'] = 'Name is required';
    } elseif (strlen(trim($name)) > 100) {
        $fields['name'] = 'Name must not exceed 100 characters';
    }

    if ($price === null || $price === '' || !is_numeric($price)
        || !is_finite((float)$price) || (float)$price < 0) {
        $fields['price'] = 'Price must be a number greater than or equal to 0';
    }

    if (filter_var($stock, FILTER_VALIDATE_INT) === false
        || (int)$stock < 0) {
        $fields['stock'] = 'Stock must be an integer greater than or equal to 0';
    }

    return $fields;
}

 
function getProductId(): ?int
{
    $id = $_GET['id'] ?? null;

    if ($id === null || filter_var($id, FILTER_VALIDATE_INT) === false
        || (int)$id < 1) {
        return null;
    }

    return (int)$id;
}

try {

    
    if ($method === 'GET') {

        if (isset($_GET['id'])) {
            $id = getProductId();

            if ($id === null) {
                respond(404, ['error' => 'not found']);
            }

            $stmt = $pdo->prepare(
                'SELECT * FROM products WHERE id = ?'
            );
            $stmt->execute([$id]);

            $product = $stmt->fetch();

            if (!$product) {
                respond(404, ['error' => 'not found']);
            }

            respond(200, $product);
        }

        $stmt = $pdo->prepare('SELECT * FROM products');
        $stmt->execute();

        respond(200, $stmt->fetchAll());
    }

    
    if ($method === 'POST') {

        $data = getJsonBody();
        $errors = validateProduct($data);

        if (!empty($errors)) {
            respond(422, [
                'error' => 'validation',
                'fields' => $errors
            ]);
        }

        $stmt = $pdo->prepare(
            'INSERT INTO products (name, price, stock)
             VALUES (?, ?, ?)'
        );

        $stmt->execute([
            trim($data['name']),
            (float)$data['price'],
            (int)($data['stock'] ?? 0)
        ]);

        $id = (int)$pdo->lastInsertId();

        $stmt = $pdo->prepare(
            'SELECT * FROM products WHERE id = ?'
        );
        $stmt->execute([$id]);

        respond(201, $stmt->fetch());
    }

    
    if ($method === 'PUT') {

        $id = getProductId();

        if ($id === null) {
            respond(404, ['error' => 'not found']);
        }

        $stmt = $pdo->prepare(
            'SELECT * FROM products WHERE id = ?'
        );
        $stmt->execute([$id]);

        if (!$stmt->fetch()) {
            respond(404, ['error' => 'not found']);
        }

        $data = getJsonBody();
        $errors = validateProduct($data);

        if (!empty($errors)) {
            respond(422, [
                'error' => 'validation',
                'fields' => $errors
            ]);
        }

        $stmt = $pdo->prepare(
            'UPDATE products
             SET name = ?, price = ?, stock = ?
             WHERE id = ?'
        );

        $stmt->execute([
            trim($data['name']),
            (float)$data['price'],
            (int)($data['stock'] ?? 0),
            $id
        ]);

        $stmt = $pdo->prepare(
            'SELECT * FROM products WHERE id = ?'
        );
        $stmt->execute([$id]);

        respond(200, $stmt->fetch());
    }

    
    if ($method === 'DELETE') {

        $id = getProductId();

        if ($id === null) {
            respond(404, ['error' => 'not found']);
        }

        $stmt = $pdo->prepare(
            'DELETE FROM products WHERE id = ?'
        );
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            respond(404, ['error' => 'not found']);
        }

        respond(200, ['deleted' => true]);
    }

    
    respond(405, ['error' => 'method not allowed']);

} catch (Throwable $e) {
    respond(500, ['error' => 'server error']);
}
