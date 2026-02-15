<?php

declare(strict_types=1);

if (!defined("WHMCS")) {
    die("This file cannot be accessed directly");
}

/**
 * Addon module configuration.
 * Required so the module appears in Setup > Addon Modules and can be activated.
 * This addon only registers the server config page hook (Authentication dropdown).
 *
 * @return array<string, mixed>
 */
function proxmoxmailgateway_config(): array
{
    return [
        "name" => "Proxmox Mail Gateway (Server Config)",
        "description" => "Adds Authentication dropdown on server config when using the Proxmox Mail Gateway server module. Activate this addon for the dropdown to appear; no settings required.",
        "version" => "1.0",
        "author" => "Nima Alizadeh",
        "language" => "english",
        "fields" => [],
    ];
}

/**
 * Activate. No schema changes; just allow activation.
 *
 * @return array{status: string, description?: string}
 */
function proxmoxmailgateway_activate(): array
{
    return [
        "status" => "success",
        "description" => "Proxmox Mail Gateway server config hook is now active. The Authentication dropdown will appear when adding or editing a server of type Proxmox Mail Gateway.",
    ];
}

/**
 * Deactivate. Nothing to undo.
 *
 * @return array{status: string, description?: string}
 */
function proxmoxmailgateway_deactivate(): array
{
    return [
        "status" => "success",
        "description" => "Server config hook has been disabled.",
    ];
}

// Load the server module hook so Authentication dropdown runs on configservers page.
$modulesDir = defined("ROOTDIR") ? (ROOTDIR . DIRECTORY_SEPARATOR . "modules") : dirname(__DIR__, 2);
$hookFile = $modulesDir . DIRECTORY_SEPARATOR . "servers" . DIRECTORY_SEPARATOR
    . "proxmoxmailgateway" . DIRECTORY_SEPARATOR . "hooks" . DIRECTORY_SEPARATOR
    . "server_auth_dropdown.php";
if (is_file($hookFile)) {
    require_once $hookFile;
}
