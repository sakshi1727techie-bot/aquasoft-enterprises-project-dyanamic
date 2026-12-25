<?php
declare(strict_types=1);

header("Content-Type: application/json; charset=UTF-8");
header("Cache-Control: no-store");
header("X-Content-Type-Options: nosniff");

if (($_SERVER["REQUEST_METHOD"] ?? "GET") !== "GET") {
    header("Allow: GET");
    http_response_code(405);
    echo json_encode(["success" => false, "message" => "Method not allowed."], JSON_UNESCAPED_UNICODE);
    exit;
}

require_once __DIR__ . "/../../includes/cms-public-settings.php";

$aquasoft_db_soft_fail = true;
require_once __DIR__ . "/../../config/db.php";

if (!$pdo instanceof PDO) {
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Settings are temporarily unavailable."], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    $placeholders = implode(",", array_fill(0, count(CMS_PUBLIC_SETTING_KEYS), "?"));
    $statement = $pdo->prepare(
        "SELECT setting_key, value_json
         FROM cms_settings
         WHERE is_public = 1
           AND setting_key IN ($placeholders)"
    );
    $statement->execute(CMS_PUBLIC_SETTING_KEYS);

    $settings = [];
    foreach ($statement->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $key = (string) $row["setting_key"];
        if (!cms_public_setting_is_allowed($key)) {
            continue;
        }

        $decoded = json_decode((string) $row["value_json"], true);
        if (!is_string($decoded)) {
            continue;
        }
        if (trim($decoded) === "") {
            continue;
        }
        if (!cms_public_setting_validate($key, $decoded)) {
            continue;
        }

        $settings[$key] = $decoded;
    }

    echo json_encode(
        ["success" => true, "settings" => $settings],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
} catch (PDOException $exception) {
    error_log("Public CMS settings database failed: " . $exception->getCode());
    http_response_code(503);
    echo json_encode(["success" => false, "message" => "Settings are temporarily unavailable."], JSON_UNESCAPED_UNICODE);
} catch (Throwable $exception) {
    error_log("Public CMS settings API failed: " . $exception->getMessage());
    http_response_code(500);
    echo json_encode(["success" => false, "message" => "Settings are temporarily unavailable."], JSON_UNESCAPED_UNICODE);
}
