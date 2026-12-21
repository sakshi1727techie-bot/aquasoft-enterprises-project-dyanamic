<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";

// Only POST requests are allowed.
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Method not allowed.");
}

// Verify CSRF token.
$csrfToken = $_POST["csrf_token"] ?? "";

if (!is_string($csrfToken) || !staff_auth_verify_csrf($csrfToken)) {
    http_response_code(403);
    exit("Invalid security token. Please go back and try again.");
}

// Validate product ID.
$productId = filter_var(
    $_POST["product_id"] ?? null,
    FILTER_VALIDATE_INT,
    ["options" => ["min_range" => 1]]
);

if (!$productId) {
    http_response_code(400);
    exit("Invalid product ID.");
}

// Only these two status values are allowed.
$newStatus = $_POST["new_status"] ?? "";

if (!in_array($newStatus, ["active", "inactive"], true)) {
    http_response_code(400);
    exit("Invalid product status.");
}

try {
    $stmt = $pdo->prepare("
        UPDATE products
        SET status = :status
        WHERE id = :id
    ");

    $stmt->execute([
        ":status" => $newStatus,
        ":id" => $productId
    ]);

    if ($stmt->rowCount() === 0) {
        $check = $pdo->prepare("
            SELECT id, status
            FROM products
            WHERE id = ?
        ");

        $check->execute([$productId]);
        $product = $check->fetch(PDO::FETCH_ASSOC);

        if (!$product) {
            http_response_code(404);
            exit("Product not found.");
        }
    }

    header("Location: index.php?status_changed=1");
    exit;

} catch (Throwable $exception) {
    error_log($exception->getMessage());

    http_response_code(500);
    exit("Unable to update product status. Please try again.");
}
