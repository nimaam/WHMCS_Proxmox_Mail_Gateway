<?php

declare(strict_types=1);

namespace WHMCS\Module\Server\ProxmoxMailGateway;

use Exception;
use WHMCS\Database\Capsule;

final class PmgServiceManager
{
    private PmgApiClient $client;

    private array $params;

    public function __construct(array $params)
    {
        $this->params = $params;
        $this->client = new PmgApiClient($params);
    }

    public function testConnection(): void
    {
        $this->client->ping();
    }

    public function create(): void
    {
        $domain = $this->resolveDomain();
        $this->client->addDomain($domain);
        $this->saveServiceDomain($domain);
    }

    public function suspend(): void
    {
        $domain = $this->resolveDomain();
        $this->client->removeDomain($domain);
    }

    public function unsuspend(): void
    {
        $domain = $this->resolveDomain();
        $this->client->addDomain($domain);
    }

    public function terminate(): void
    {
        $domain = $this->resolveDomain();
        $this->client->removeDomain($domain);
    }

    public function getClientAreaData(): array
    {
        $domain = $this->resolveDomain();
        $stats = $this->client->getDomainStatistics($domain, 24);

        return [
            "domain" => $domain,
            "smtp_host" => (string) ($this->params["serverhostname"] ?: $this->params["serverip"] ?: ""),
            "smtp_port" => (int) ($this->params["configoption1"] ?: 25),
            "email_sent_count" => $this->calculateSentCount($stats),
            "can_edit_domain" => $this->canEditDomain(),
        ];
    }

    public function updateDomain(string $newDomain): void
    {
        if (!$this->canEditDomain()) {
            throw new Exception("Domain editing is disabled for this product.");
        }

        $currentDomain = $this->resolveDomain();
        $normalizedNewDomain = $this->normalizeDomain($newDomain);
        if ($currentDomain === $normalizedNewDomain) {
            return;
        }

        $this->client->addDomain($normalizedNewDomain);
        $this->client->removeDomain($currentDomain);
        $this->saveServiceDomain($normalizedNewDomain);
    }

    private function canEditDomain(): bool
    {
        return (bool) ($this->params["configoption2"] ?? false);
    }

    private function resolveDomain(): string
    {
        $serviceDomain = $this->normalizeDomain((string) ($this->params["domain"] ?? ""));
        if ($serviceDomain !== "") {
            return $serviceDomain;
        }

        $customFields = $this->params["customfields"] ?? [];
        if (is_array($customFields)) {
            foreach (["Domain", "domain"] as $key) {
                if (!empty($customFields[$key])) {
                    return $this->normalizeDomain((string) $customFields[$key]);
                }
            }
        }

        throw new Exception(
            "No domain was found for this service. Set service domain or custom field Domain."
        );
    }

    private function saveServiceDomain(string $domain): void
    {
        $serviceId = (int) ($this->params["serviceid"] ?? 0);
        if ($serviceId <= 0) {
            return;
        }

        Capsule::table("tblhosting")
            ->where("id", "=", $serviceId)
            ->update(["domain" => $domain]);
    }

    private function normalizeDomain(string $domain): string
    {
        return strtolower(trim($domain));
    }

    private function calculateSentCount(array $stats): int
    {
        $count = 0;
        foreach ($stats as $row) {
            if (!is_array($row)) {
                continue;
            }

            $count += (int) ($row["count"] ?? $row["mailcount"] ?? 0);
        }

        return $count;
    }
}

