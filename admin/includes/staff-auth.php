<?php
declare(strict_types=1);

/**
 * AquaSoft Staff Authentication
 * Separate session for Admin, Developer,
 * Executive and Affiliate.
 */

function staff_auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (headers_sent($file, $line)) {
        throw new RuntimeException(
            "Staff session cannot start after output."
        );
    }

    ini_set("session.use_strict_mode", "1");
    ini_set("session.use_only_cookies", "1");
    ini_set("session.use_trans_sid", "0");

    session_name("AQUASOFT_STAFF");

    $https = isset($_SERVER["HTTPS"])
        && strtolower((string) $_SERVER["HTTPS"]) !== "off";

    $https = $https || (
        isset($_SERVER["SERVER_PORT"])
        && (int) $_SERVER["SERVER_PORT"] === 443
    );

    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/aquasoft-website/admin/",
        "secure" => $https,
        "httponly" => true,
        "samesite" => "Lax"
    ]);

    if (!session_start()) {
        throw new RuntimeException(
            "Unable to start staff session."
        );
    }

    if (isset($_SESSION["staff_id"])) {
        $now = time();
        $authenticatedAt = $_SESSION["staff_authenticated_at"] ?? null;
        $lastActivityAt = $_SESSION["staff_last_activity_at"] ?? null;

        if (
            !is_int($authenticatedAt)
            || !is_int($lastActivityAt)
            || $now - $lastActivityAt > 1800
            || $now - $authenticatedAt > 43200
        ) {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            $_SESSION["staff_last_activity_at"] = $now;
        }
    }
}

function staff_auth_allowed_roles(): array
{
    return [
        "admin",
        "developer",
        "executive",
        "affiliate"
    ];
}

function staff_auth_current_user(): ?array
{
    if (!isset($_SESSION["staff_id"])) {
        return null;
    }

    return [
        "id" => $_SESSION["staff_id"],
        "name" => $_SESSION["staff_name"] ?? "",
        "email" => $_SESSION["staff_email"] ?? "",
        "role" => $_SESSION["staff_role"] ?? ""
    ];
}

function staff_auth_require_login(): void
{
    if (staff_auth_current_user() === null) {
        header("Location: /aquasoft-website/admin/login.php");
        exit;
    }
}

function staff_auth_require_role(array $allowedRoles): void
{
    staff_auth_require_login();

    $user = staff_auth_current_user();

    if (
        $user === null
        || !in_array($user["role"], $allowedRoles, true)
    ) {
        http_response_code(403);
        exit("Access denied.");
    }
}

function staff_auth_csrf_token(): string
{
    if (
        !isset($_SESSION["staff_csrf_token"])
        || !is_string($_SESSION["staff_csrf_token"])
    ) {
        $_SESSION["staff_csrf_token"] = bin2hex(random_bytes(32));
    }

    return $_SESSION["staff_csrf_token"];
}

function staff_auth_verify_csrf(string $token): bool
{
    $expected = $_SESSION["staff_csrf_token"] ?? "";

    return is_string($expected)
        && $expected !== ""
        && hash_equals($expected, $token);
}
