<?php

declare(strict_types=1);

if (!defined("WHMCS")) {
    exit("This file cannot be accessed directly");
}

require_once __DIR__ . "/lib/PmgApiClient.php";
require_once __DIR__ . "/lib/PmgServiceManager.php";

use WHMCS\Module\Server\ProxmoxMailGateway\PmgServiceManager;

function proxmoxmailgateway_MetaData(): array
{
    return [
        "DisplayName" => "Proxmox Mail Gateway",
        "APIVersion" => "1.1",
        "RequiresServer" => true,
    ];
}

function proxmoxmailgateway_ConfigOptions(): array
{
    return [
        "SMTP Port" => [
            "Type" => "text",
            "Size" => "10",
            "Default" => "25",
            "Description" => "SMTP relay port shown to clients.",
        ],
        "Allow Client Domain Change" => [
            "Type" => "yesno",
            "Description" => "Allow client to edit their provisioned domain.",
        ],
    ];
}

function proxmoxmailgateway_TestConnection(array $params): array
{
    try {
        $manager = new PmgServiceManager($params);
        $manager->testConnection();

        return [
            "success" => true,
            "error" => "",
        ];
    } catch (Exception $exception) {
        return [
            "success" => false,
            "error" => $exception->getMessage(),
        ];
    }
}

function proxmoxmailgateway_CreateAccount(array $params): string
{
    return proxmoxmailgateway_executeAction("CreateAccount", $params, static function (
        PmgServiceManager $manager
    ): void {
        $manager->create();
    });
}

function proxmoxmailgateway_SuspendAccount(array $params): string
{
    return proxmoxmailgateway_executeAction("SuspendAccount", $params, static function (
        PmgServiceManager $manager
    ): void {
        $manager->suspend();
    });
}

function proxmoxmailgateway_UnsuspendAccount(array $params): string
{
    return proxmoxmailgateway_executeAction("UnsuspendAccount", $params, static function (
        PmgServiceManager $manager
    ): void {
        $manager->unsuspend();
    });
}

function proxmoxmailgateway_TerminateAccount(array $params): string
{
    return proxmoxmailgateway_executeAction("TerminateAccount", $params, static function (
        PmgServiceManager $manager
    ): void {
        $manager->terminate();
    });
}

function proxmoxmailgateway_ClientArea(array $params): array
{
    try {
        $manager = new PmgServiceManager($params);

        $actionMessage = "";
        if (
            isset($_POST["pmg_action"]) &&
            $_POST["pmg_action"] === "update-domain" &&
            isset($_POST["new_domain"])
        ) {
            check_token("WHMCS.default");
            $manager->updateDomain((string) $_POST["new_domain"]);
            $actionMessage = "Domain updated successfully.";
        }

        $vars = $manager->getClientAreaData();
        $vars["action_message"] = $actionMessage;
        $vars["modulelink"] = $params["modulelink"] ?? "";
        $vars["token"] = generate_token("plain");

        return [
            "templatefile" => "templates/clientarea",
            "vars" => $vars,
        ];
    } catch (Exception $exception) {
        return [
            "templatefile" => "templates/clientarea",
            "vars" => [
                "error_message" => $exception->getMessage(),
                "domain" => "",
                "smtp_host" => "",
                "smtp_port" => "",
                "email_sent_count" => 0,
                "can_edit_domain" => false,
                "modulelink" => $params["modulelink"] ?? "",
                "token" => generate_token("plain"),
            ],
        ];
    }
}

function proxmoxmailgateway_AdminCustomButtonArray(): array
{
    return [
        "Sync Domain Status" => "SyncDomainStatus",
    ];
}

function proxmoxmailgateway_SyncDomainStatus(array $params): string
{
    return proxmoxmailgateway_executeAction("SyncDomainStatus", $params, static function (
        PmgServiceManager $manager
    ): void {
        $manager->getClientAreaData();
    });
}

function proxmoxmailgateway_executeAction(
    string $action,
    array $params,
    callable $callback
): string {
    try {
        $manager = new PmgServiceManager($params);
        $callback($manager);
        logModuleCall(
            "proxmoxmailgateway",
            $action,
            [
                "serviceid" => $params["serviceid"] ?? null,
                "domain" => $params["domain"] ?? null,
            ],
            "success"
        );

        return "success";
    } catch (Exception $exception) {
        logModuleCall(
            "proxmoxmailgateway",
            $action,
            [
                "serviceid" => $params["serviceid"] ?? null,
                "domain" => $params["domain"] ?? null,
            ],
            null,
            $exception->getMessage()
        );

        return $exception->getMessage();
    }
}

