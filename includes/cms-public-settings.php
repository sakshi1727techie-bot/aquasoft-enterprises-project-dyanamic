<?php
declare(strict_types=1);

const CMS_PUBLIC_SETTING_KEYS = [
    "general.site_name",
    "general.site_tagline",
    "general.website_status_message",
    "general.copyright_text",
    "branding.logo_url",
    "branding.logo_alt_text",
    "branding.favicon_url",
    "branding.brand_name_short",
    "branding.default_social_image_url",
    "contact.support_phone_display",
    "contact.support_email",
    "contact.whatsapp_number",
    "contact.whatsapp_default_message",
    "business.address_line",
    "business.address_city",
    "business.address_state",
    "business.address_pincode",
    "business.address_country",
    "business.working_hours_text",
    "business.working_days_text",
    "business.map_url",
    "social.facebook_url",
    "social.instagram_url",
    "social.youtube_url",
    "social.linkedin_url",
    "social.x_url",
    "social.whatsapp_url",
    "footer.description",
    "footer.copyright_text",
    "footer.support_heading",
    "footer.policy_heading",
    "footer.developer_credit_text",
];

function cms_public_setting_is_allowed(string $key): bool
{
    return in_array($key, CMS_PUBLIC_SETTING_KEYS, true);
}

function cms_public_setting_validate(string $key, string $value): bool
{
    if (strlen($value) > 2000) {
        return false;
    }

    if (str_contains($key, "email")) {
        return $value === "" || filter_var($value, FILTER_VALIDATE_EMAIL) !== false;
    }

    if (
        str_contains($key, "_url")
        || str_contains($key, "map_url")
    ) {
        if ($value === "") {
            return true;
        }

        if (
            str_starts_with($key, "branding.")
            && !str_contains($key, "_url/")
            && (str_starts_with($value, "/") || str_starts_with($value, "./") || str_starts_with($value, "../"))
        ) {
            return !preg_match('/[\r\n\0]/', $value);
        }

        $parts = parse_url($value);
        return is_array($parts)
            && isset($parts["scheme"], $parts["host"])
            && in_array(strtolower((string) $parts["scheme"]), ["http", "https"], true)
            && filter_var($value, FILTER_VALIDATE_URL) !== false;
    }

    if (
        $key === "contact.support_phone_display"
        || $key === "contact.whatsapp_number"
    ) {
        if ($value === "") {
            return true;
        }
        return preg_match('/^\+?[0-9][0-9 ()\-]{5,24}[0-9]$/D', $value) === 1;
    }

    if ($key === "business.address_pincode") {
        return $value === "" || preg_match('/^[0-9]{6}$/D', $value) === 1;
    }

    if (
        $key === "contact.whatsapp_default_message"
        || $key === "footer.description"
        || $key === "business.address_line"
    ) {
        return preg_match('/\0/', $value) !== 1;
    }

    return preg_match('/[\r\n\0]/', $value) !== 1;
}
