<?php
declare(strict_types=1);

if (!defined("WHMCS")) {
    exit("This file cannot be accessed directly");
}

// Ensure PMG server module admin-page enhancements are loaded on WHMCS admin pages.
$hookFile = __DIR__ . "/../../modules/servers/proxmoxmailgateway/hooks/server_auth_dropdown.php";
if (file_exists($hookFile)) {
    require_once $hookFile;
}
