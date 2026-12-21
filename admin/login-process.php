<?php
declare(strict_types=1);

require_once __DIR__ . "/includes/staff-auth.php";
require_once __DIR__ . "/../config/db.php";

staff_auth_start_session();

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: login.php");
    exit;
}

$csrf = $_POST["csrf_token"] ?? "";

if (!is_string($csrf) || !staff_auth_verify_csrf($csrf)) {
    http_response_code(403);
    exit("Invalid or expired session. Please refresh and try again.");
}

$email = strtolower(trim((string) ($_POST["email"] ?? "")));
$password = (string) ($_POST["password"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    header("Location: login.php?error=invalid");
    exit;
}

try {
    $stmt = $pdo->prepare(
        "SELECT id, name, email, password_hash, role, status
         FROM admins
         WHERE email = :email
         LIMIT 1"
    );

    $stmt->execute(["email" => $email]);
    $staff = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$staff
        || $staff["status"] !== "active"
        || !in_array($staff["role"], staff_auth_allowed_roles(), true)
        || !password_verify($password, $staff["password_hash"])
    ) {
        header("Location: login.php?error=invalid");
        exit;
    }

    if (!session_regenerate_id(true)) {
        throw new RuntimeException("Session regeneration failed.");
    }

    $_SESSION["staff_id"] = (int) $staff["id"];
    $_SESSION["staff_name"] = $staff["name"];
    $_SESSION["staff_email"] = $staff["email"];
    $_SESSION["staff_role"] = $staff["role"];
    $_SESSION["staff_authenticated_at"] = time();
    $_SESSION["staff_last_activity_at"] = time();

    $_SESSION["staff_csrf_token"] = bin2hex(random_bytes(32));

    $dashboards = [
        "admin" => "dashboard/admin.php",
        "developer" => "dashboard/developer.php",
        "executive" => "dashboard/executive.php",
        "affiliate" => "dashboard/affiliate.php"
    ];

    header("Location: " . $dashboards[$staff["role"]]);
    exit;

} catch (Throwable $error) {
    error_log("Staff login error: " . $error->getMessage());
    http_response_code(500);
    exit("Something went wrong. Please try again.");
}
