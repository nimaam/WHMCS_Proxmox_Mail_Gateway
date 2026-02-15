<?php

declare(strict_types=1);

namespace WHMCS\Module\Server\ProxmoxMailGateway;

use Exception;

final class PmgApiClient
{
    private const AUTH_PAM = "linux pam standard authentication";

    private const AUTH_PMG = "proxmox mail gateway authentication server";

    private const AUTH_TOKEN = "api tokens";

    private string $baseUrl;

    private bool $verifyTls;

    private string $authMode;

    private string $username;

    private string $password;

    private string $ticket = "";

    private string $csrfToken = "";

    public function __construct(array $params)
    {
        $hostname = (string) ($params["serverhostname"] ?: $params["serverip"] ?: "");
        if ($hostname === "") {
            throw new Exception("Server hostname or IP is required.");
        }

        $accessHashRaw = (string) ($params["serveraccesshash"] ?? "");
        $cfg = $this->parseAccessHashConfig($accessHashRaw);

        $port = (int) ($params["serverport"] ?: 8006);
        if ($cfg["overwritePort"]) {
            $port = (int) $cfg["port"];
        }
        if ($port <= 0) {
            $port = 8006;
        }

        $secure = (bool) ($params["serversecure"] ?? true);
        $scheme = $secure ? "https" : "http";
        $this->baseUrl = sprintf("%s://%s:%d/api2/json", $scheme, $hostname, $port);

        $this->verifyTls = $secure;
        $this->authMode = $this->normalizeAuthMode($cfg["auth"]);
        $this->username = (string) ($params["serverusername"] ?? "");
        $this->password = (string) ($params["serverpassword"] ?? "");
    }

    public function ping(): array
    {
        return $this->request("GET", "/version");
    }

    public function addDomain(string $domain): array
    {
        return $this->request("POST", "/config/domains", ["domain" => $domain]);
    }

    public function removeDomain(string $domain): array
    {
        return $this->request("DELETE", "/config/domains/" . rawurlencode($domain));
    }

    public function listDomains(): array
    {
        return $this->request("GET", "/config/domains");
    }

    public function getDomainStatistics(string $domain, int $hours = 24): array
    {
        $end = time();
        $start = $end - ($hours * 3600);

        return $this->request(
            "GET",
            "/statistics/sender",
            [],
            [
                "starttime" => $start,
                "endtime" => $end,
                "address" => "@" . ltrim($domain, "@"),
            ]
        );
    }

    private function request(string $method, string $path, array $payload = [], array $query = []): array
    {
        $headers = ["Accept: application/json"];

        if ($this->isTokenAuth()) {
            $headers[] = "Authorization: PMGAPIToken=" . $this->buildApiToken();
        } else {
            $this->ensureTicket();
            $headers[] = "Cookie: PMGAuthCookie=" . $this->ticket;
            if ($method !== "GET") {
                $headers[] = "CSRFPreventionToken: " . $this->csrfToken;
            }
        }

        $url = $this->baseUrl . $path;
        if ($query !== []) {
            $url .= "?" . http_build_query($query);
        }

        $ch = curl_init($url);
        if ($ch === false) {
            throw new Exception("Unable to initialize PMG API request.");
        }

        $jsonPayload = $payload !== [] ? http_build_query($payload) : "";
        curl_setopt_array(
            $ch,
            [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_CUSTOMREQUEST => $method,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => $this->verifyTls,
                CURLOPT_SSL_VERIFYHOST => $this->verifyTls ? 2 : 0,
            ]
        );

        if ($jsonPayload !== "") {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
        }

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false || $curlError !== "") {
            throw new Exception("PMG API request failed: " . $curlError);
        }

        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded)) {
            throw new Exception("PMG API returned invalid JSON response.");
        }

        if ($httpCode >= 400) {
            $message = (string) ($decoded["errors"] ?? $decoded["message"] ?? "HTTP " . $httpCode);
            throw new Exception("PMG API returned error: " . $message);
        }

        return (array) ($decoded["data"] ?? []);
    }

    private function ensureTicket(): void
    {
        if ($this->ticket !== "") {
            return;
        }

        if ($this->username === "" || $this->password === "") {
            throw new Exception(
                "Username/password are required for non-token PMG authentication."
            );
        }

        $ch = curl_init($this->baseUrl . "/access/ticket");
        if ($ch === false) {
            throw new Exception("Unable to initialize PMG auth request.");
        }

        $postData = http_build_query(
            [
                "username" => $this->getTicketUsername(),
                "password" => $this->password,
            ]
        );

        curl_setopt_array(
            $ch,
            [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $postData,
                CURLOPT_HTTPHEADER => ["Accept: application/json"],
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 20,
                CURLOPT_SSL_VERIFYPEER => $this->verifyTls,
                CURLOPT_SSL_VERIFYHOST => $this->verifyTls ? 2 : 0,
            ]
        );

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($responseBody === false || $curlError !== "") {
            throw new Exception("PMG authentication failed: " . $curlError);
        }

        $decoded = json_decode($responseBody, true);
        if (!is_array($decoded)) {
            throw new Exception("PMG authentication returned invalid JSON.");
        }

        if ($httpCode >= 400) {
            $message = (string) ($decoded["errors"] ?? $decoded["message"] ?? "HTTP " . $httpCode);
            throw new Exception("PMG authentication error: " . $message);
        }

        $data = (array) ($decoded["data"] ?? []);
        $this->ticket = (string) ($data["ticket"] ?? "");
        $this->csrfToken = (string) ($data["CSRFPreventionToken"] ?? "");

        if ($this->ticket === "") {
            throw new Exception("PMG authentication did not return a ticket.");
        }
    }

    private function isTokenAuth(): bool
    {
        return $this->authMode === self::AUTH_TOKEN;
    }

    private function buildApiToken(): string
    {
        if ($this->username === "" || $this->password === "") {
            throw new Exception(
                "For API Tokens mode, use Username as Token ID and Password as Token Secret."
            );
        }

        return $this->username . "=" . $this->password;
    }

    private static function contains(string $haystack, string $needle): bool
    {
        return $needle !== "" && strpos($haystack, $needle) !== false;
    }

    
/**
 * Access Hash may contain either:
 *  - a plain auth label/value ("pam", "pmg", "PMGAPIToken", or old label strings)
 *  - JSON: {"auth":"pam","overwritePort":true,"port":8006}
 *  - INI-like lines: auth=pam\noverwritePort=1\nport=8006
 *
 * @return array{auth:string, overwritePort:bool, port:int}
 */
private function parseAccessHashConfig(string $raw): array
{
    $raw = trim($raw);
    $cfg = [
        "auth" => $raw,
        "overwritePort" => false,
        "port" => 8006,
    ];

    if ($raw === "") {
        return $cfg;
    }

    // JSON form
    if ($raw[0] === "{" && substr($raw, -1) === "}") {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            if (isset($decoded["auth"]) && is_string($decoded["auth"])) {
                $cfg["auth"] = $decoded["auth"];
            }
            if (array_key_exists("overwritePort", $decoded)) {
                $cfg["overwritePort"] = (bool) $decoded["overwritePort"];
            }
            if (isset($decoded["port"])) {
                $cfg["port"] = (int) $decoded["port"];
            }
            return $cfg;
        }
    }

    // INI-like lines
    if (strpos($raw, "\n") !== false || strpos($raw, "=") !== false) {
        $lines = preg_split('/\r\n|\r|\n/', $raw) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === "") {
                continue;
            }
            if (strpos($line, "=") === false) {
                continue;
            }
            [$k, $v] = array_map("trim", explode("=", $line, 2));
            $kl = strtolower($k);
            if ($kl === "auth") {
                $cfg["auth"] = (string) $v;
            } elseif ($kl === "overwriteport") {
                $cfg["overwritePort"] = in_array(strtolower((string) $v), ["1","true","yes","on"], true);
            } elseif ($kl === "port") {
                $cfg["port"] = (int) $v;
            }
        }
    }

    return $cfg;
}

private function normalizeAuthMode(string $value): string
    {
        $lower = strtolower(trim($value));
        if ($lower === "") {
            return self::AUTH_PAM;
        }

        // New short values (what we store in WHMCS server Access Hash)
        if ($lower === "pam") {
            return self::AUTH_PAM;
        }
        if ($lower === "pmg") {
            return self::AUTH_PMG;
        }
        if ($lower === "pmgapitoken") {
            return self::AUTH_TOKEN;
        }

        // Exact old values
        if ($lower === self::AUTH_PAM) {
            return self::AUTH_PAM;
        }
        if ($lower === self::AUTH_PMG) {
            return self::AUTH_PMG;
        }
        if ($lower === self::AUTH_TOKEN) {
            return self::AUTH_TOKEN;
        }

        // Backward compatibility with old labels / free-text
        if (self::contains($lower, "api token")) {
            return self::AUTH_TOKEN;
        }
        if (self::contains($lower, "authentication server")) {
            return self::AUTH_PMG;
        }
        if (self::contains($lower, "linux pam")) {
            return self::AUTH_PAM;
        }

        return self::AUTH_PAM;
    }

    private function getTicketUsername(): string
    {
        if (self::contains($this->username, "@")) {
            return $this->username;
        }

        if ($this->authMode === self::AUTH_PMG) {
            return $this->username . "@pmg";
        }

        return $this->username . "@pam";
    }
}
