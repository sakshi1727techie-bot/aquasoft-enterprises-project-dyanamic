<?php
declare(strict_types=1);

require_once __DIR__ . "/../includes/staff-auth.php";

staff_auth_start_session();
staff_auth_require_role(["admin"]);

require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../includes/cms-public-settings.php";

$registry = [
    "General" => [
        "general.site_name" => "Site name",
        "general.site_tagline" => "Site tagline",
        "general.website_status_message" => "Website status message",
        "general.copyright_text" => "Copyright text",
    ],
    "Logo and branding" => [
        "branding.logo_url" => "Logo reference",
        "branding.logo_alt_text" => "Logo alt text",
        "branding.favicon_url" => "Favicon reference",
        "branding.brand_name_short" => "Short brand name",
        "branding.default_social_image_url" => "Default social image reference",
    ],
    "Contact" => [
        "contact.support_phone" => "Support phone",
        "contact.support_phone_display" => "Support phone display",
        "contact.support_email" => "Support email",
        "contact.whatsapp_number" => "WhatsApp number",
        "contact.whatsapp_default_message" => "WhatsApp default message",
    ],
    "Business address and hours" => [
        "business.address_line" => "Address line",
        "business.address_city" => "City",
        "business.address_state" => "State",
        "business.address_pincode" => "PIN code",
        "business.address_country" => "Country",
        "business.working_hours_text" => "Working hours",
        "business.working_days_text" => "Working days",
        "business.map_url" => "Map URL",
        "business.map_embed_url" => "Map embed URL",
    ],
    "Social media" => [
        "social.facebook_url" => "Facebook URL",
        "social.instagram_url" => "Instagram URL",
        "social.youtube_url" => "YouTube URL",
        "social.linkedin_url" => "LinkedIn URL",
        "social.x_url" => "X URL",
        "social.whatsapp_url" => "WhatsApp URL",
    ],
    "Footer" => [
        "footer.description" => "Footer description",
        "footer.copyright_text" => "Footer copyright text",
        "footer.support_heading" => "Support heading",
        "footer.policy_heading" => "Policy heading",
        "footer.developer_credit_text" => "Developer credit text",
    ],
];

$allowedKeys = [];
foreach ($registry as $group => $fields) {
    foreach ($fields as $key => $label) {
        $allowedKeys[$key] = $group;
    }
}

function cms_e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ""), ENT_QUOTES, "UTF-8");
}

$message = "";
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";
    if (!is_string($token) || !staff_auth_verify_csrf($token)) {
        $error = "Invalid or expired session. Please refresh and try again.";
    } elseif (!isset($_POST["settings"]) || !is_array($_POST["settings"])) {
        $error = "No settings were submitted.";
    } else {
        $submitted = $_POST["settings"];
        if ($submitted === []) {
            $error = "No settings were submitted.";
        } else {
            $structureValid = true;
            foreach ($submitted as $key => $rawValue) {
                if (!is_string($key) || !is_string($rawValue)) {
                    $structureValid = false;
                    break;
                }
            }

            $publicVisibility = $_POST["public_settings"] ?? [];
            if (!is_array($publicVisibility)) {
                $structureValid = false;
                $publicVisibility = [];
            }
            $visibilityValid = true;
            foreach ($publicVisibility as $key => $rawPublic) {
                if (
                    !is_string($key)
                    || !cms_public_setting_is_allowed($key)
                    || !is_string($rawPublic)
                    || !in_array($rawPublic, ["0", "1"], true)
                ) {
                    $visibilityValid = false;
                    break;
                }
            }

            $unexpected = array_diff(array_keys($submitted), array_keys($allowedKeys));
            $unexpectedVisibility = array_diff(array_keys($publicVisibility), CMS_PUBLIC_SETTING_KEYS);
            if (!$structureValid || !$visibilityValid) {
                $error = "Invalid setting structure.";
            } elseif ($unexpected !== [] || $unexpectedVisibility !== []) {
                $error = "An unsupported setting was submitted.";
            } else {
                $user = staff_auth_current_user();
                $staffId = $user !== null ? (int) $user["id"] : 0;

                try {
                    $pdo->beginTransaction();

                    $select = $pdo->prepare(
                        "SELECT id, setting_key, value_json, is_public
                         FROM cms_settings
                         WHERE setting_key = :setting_key
                         LIMIT 1
                         FOR UPDATE"
                    );
                    $insert = $pdo->prepare(
                        "INSERT INTO cms_settings
                            (setting_key, setting_group, value_type, value_json, is_public, updated_by)
                         VALUES
                            (:setting_key, :setting_group, 'string', :value_json, 0, :updated_by)"
                    );
                    $update = $pdo->prepare(
                        "UPDATE cms_settings
                         SET setting_group = :setting_group,
                             value_type = 'string',
                             value_json = :value_json,
                             updated_by = :updated_by
                         WHERE id = :id"
                    );
                    $history = $pdo->prepare(
                        "INSERT INTO cms_setting_history
                            (setting_id, setting_key, action_type, old_value_json, new_value_json, changed_by)
                         VALUES
                            (:setting_id, :setting_key, :action_type, :old_value_json, :new_value_json, :changed_by)"
                    );
                    $visibilityUpdate = $pdo->prepare(
                        "UPDATE cms_settings
                         SET is_public = :is_public, updated_by = :updated_by
                         WHERE setting_key = :setting_key"
                    );

                    $finalValues = [];
                    foreach ($submitted as $key => $rawValue) {
                        $group = $allowedKeys[$key];
                        $value = trim($rawValue);
                        if (strlen($value) > 2000) {
                            throw new InvalidArgumentException("A setting value is too long.");
                        }
                        if (!cms_public_setting_validate($key, $value)) {
                            throw new InvalidArgumentException("A setting value is invalid.");
                        }

                        $valueJson = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        if (!is_string($valueJson)) {
                            throw new RuntimeException("Unable to encode setting.");
                        }

                        $select->execute([":setting_key" => $key]);
                        $existing = $select->fetch(PDO::FETCH_ASSOC);

                        if (is_array($existing)) {
                            $settingId = (int) $existing["id"];
                            $oldValueJson = (string) $existing["value_json"];

                            $update->execute([
                                ":setting_group" => $group,
                                ":value_json" => $valueJson,
                                ":updated_by" => $staffId,
                                ":id" => $settingId,
                            ]);

                            $history->execute([
                                ":setting_id" => $settingId,
                                ":setting_key" => $key,
                                ":action_type" => "update",
                                ":old_value_json" => $oldValueJson,
                                ":new_value_json" => $valueJson,
                                ":changed_by" => $staffId,
                            ]);
                        } else {
                            $insert->execute([
                                ":setting_key" => $key,
                                ":setting_group" => $group,
                                ":value_json" => $valueJson,
                                ":updated_by" => $staffId,
                            ]);
                            $settingId = (int) $pdo->lastInsertId();

                            $history->execute([
                                ":setting_id" => $settingId,
                                ":setting_key" => $key,
                                ":action_type" => "create",
                                ":old_value_json" => null,
                                ":new_value_json" => $valueJson,
                                ":changed_by" => $staffId,
                            ]);
                        }
                        $finalValues[$key] = $value;
                    }

                    foreach ($publicVisibility as $key => $rawPublic) {
                        $value = $finalValues[$key] ?? null;
                        if ($value === null) {
                            $select->execute([":setting_key" => $key]);
                            $existing = $select->fetch(PDO::FETCH_ASSOC);
                            if (is_array($existing)) {
                                $decoded = json_decode((string) $existing["value_json"], true);
                                $value = is_string($decoded) ? $decoded : null;
                            }
                        }

                        if ($rawPublic === "1") {
                            if (!is_string($value) || trim($value) === "" || !cms_public_setting_validate($key, $value)) {
                                throw new InvalidArgumentException("A public setting must have a valid value.");
                            }
                        }

                        $visibilityUpdate->execute([
                            ":is_public" => (int) $rawPublic,
                            ":updated_by" => $staffId,
                            ":setting_key" => $key,
                        ]);
                        if ((int) $rawPublic === 1 && $value === null) {
                            throw new InvalidArgumentException("A public setting must exist.");
                        }
                    }

                    $pdo->commit();
                    $message = "Website settings saved.";
                } catch (InvalidArgumentException $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = $exception->getMessage();
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log("CMS settings save failed: " . $exception->getMessage());
                    $error = "Settings could not be saved.";
                }
            }
        }
    }
}

$stored = [];
$storedPublic = [];
try {
    $placeholders = implode(",", array_fill(0, count($allowedKeys), "?"));
    $keys = array_keys($allowedKeys);
    $load = $pdo->prepare(
        "SELECT setting_key, value_json, is_public
         FROM cms_settings
         WHERE setting_key IN ($placeholders)"
    );
    $load->execute($keys);
    foreach ($load->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $decoded = json_decode((string) $row["value_json"], true);
        $stored[(string) $row["setting_key"]] = is_string($decoded) ? $decoded : "";
        $storedPublic[(string) $row["setting_key"]] = ((int) $row["is_public"] === 1);
    }
} catch (Throwable $exception) {
    error_log("CMS settings load failed: " . $exception->getMessage());
    $error = $error !== "" ? $error : "Settings could not be loaded.";
}

$csrfToken = staff_auth_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Website Settings | AquaSoft Admin</title>
    <link rel="stylesheet" href="settings.css">
</head>
<body>
<main class="cms-settings">
    <header class="page-header">
        <div>
            <h1>Website Settings</h1>
            <p>Private Admin CMS configuration. Public website integration is not enabled.</p>
        </div>
    </header>

    <?php if ($message !== ""): ?>
        <div class="notice success" role="status"><?= cms_e($message) ?></div>
    <?php endif; ?>
    <?php if ($error !== ""): ?>
        <div class="notice error" role="alert"><?= cms_e($error) ?></div>
    <?php endif; ?>

    <form method="post" class="settings-form">
        <input type="hidden" name="csrf_token" value="<?= cms_e($csrfToken) ?>">

        <?php foreach ($registry as $groupName => $fields): ?>
            <section class="settings-panel">
                <h2><?= cms_e($groupName) ?></h2>
                <div class="fields">
                    <?php foreach ($fields as $key => $label): ?>
                        <div class="field-row<?= cms_public_setting_is_allowed($key) ? "" : " field-row-full" ?>">
                            <div class="field">
                                <div class="field-label" id="label-<?= cms_e(str_replace(".", "-", $key)) ?>"><?= cms_e($label) ?></div>
                                <div class="field-control-row">
                                    <?php if (str_contains($key, "message") || str_contains($key, "description") || str_contains($key, "address_line")): ?>
                                        <textarea id="setting-<?= cms_e(str_replace(".", "-", $key)) ?>" name="settings[<?= cms_e($key) ?>]" rows="3" aria-labelledby="label-<?= cms_e(str_replace(".", "-", $key)) ?>"><?= cms_e($stored[$key] ?? "") ?></textarea>
                                    <?php else: ?>
                                        <input id="setting-<?= cms_e(str_replace(".", "-", $key)) ?>" type="text" name="settings[<?= cms_e($key) ?>]" value="<?= cms_e($stored[$key] ?? "") ?>" aria-labelledby="label-<?= cms_e(str_replace(".", "-", $key)) ?>">
                                    <?php endif; ?>
                                    <?php if (cms_public_setting_is_allowed($key)): ?>
                                        <label class="visibility-control">
                                            <input type="hidden" name="public_settings[<?= cms_e($key) ?>]" value="0">
                                            <input type="checkbox" name="public_settings[<?= cms_e($key) ?>]" value="1" <?= !empty($storedPublic[$key]) ? "checked" : "" ?>>
                                            <span>Public</span>
                                        </label>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <div class="form-actions">
            <button type="submit">Save settings</button>
        </div>
    </form>
</main>
</body>
</html>
