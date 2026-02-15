# Proxmox Mail Gateway for WHMCS

Provisioning module that integrates **Proxmox Mail Gateway (PMG)** with WHMCS. Provision mail domains to customers so they can send email via your PMG server.

---

## Features

- **Server module:** Create, suspend, unsuspend, and terminate PMG domains from WHMCS.
- **Server config page (Add/Edit Server):** When the server type is *Proxmox Mail Gateway*, the **Access Hash** field is replaced by an **Authentication** dropdown:
  - Linux PAM Standard Authentication  
  - Proxmox Mail Gateway authentication server  
  - API Tokens  
  Port is **not** customized on the server config page; use WHMCS’s standard Port field (default 8006 for PMG API) if needed.
- **Product options:** SMTP Port (shown to clients; default 25), Allow Client Domain Change (yes/no).
- **Client area:** Customers see Domain, SMTP Host, SMTP Port, and Emails Sent (last 24 hours). If allowed, they can update their domain.
- **Admin:** Custom button *Sync Domain Status* on the service.

---

## Requirements

- WHMCS 8.x (or compatible).
- Proxmox Mail Gateway with API enabled (HTTPS, default port 8006).
- PHP with cURL and JSON.

---

## File Structure

```
modules/
├── addons/
│   └── proxmoxmailgateway/
│       └── proxmoxmailgateway.php    # Addon: loads server hook (activate in Setup > Addon Modules)
└── servers/
    └── proxmoxmailgateway/
        ├── proxmoxmailgateway.php    # Server module entry
        ├── whmcs.json                # Module metadata (name: proxmoxmailgateway)
        ├── logo.png                  # Module logo
        ├── lib/
        │   ├── PmgApiClient.php      # PMG API client (auth, domains, statistics)
        │   └── PmgServiceManager.php # Provisioning and client-area data
        ├── hooks/
        │   └── server_auth_dropdown.php  # Replaces Access Hash with Authentication dropdown on config servers page
        └── templates/
            └── clientarea.tpl        # Client-area view (domain, SMTP, stats, update domain form)
```

No files in `includes/hooks/` are required; the addon loads the hook.

---

## Installation

1. **Copy files into WHMCS**
   - `modules/servers/proxmoxmailgateway/` → your WHMCS `modules/servers/`
   - `modules/addons/proxmoxmailgateway/` → your WHMCS `modules/addons/`

2. **Activate the addon**  
   Setup → Addon Modules → find **Proxmox Mail Gateway (Server Config)** → **Activate** → Save.  
   This loads the hook that shows the Authentication dropdown on the server config page.

3. **Add a server**  
   Configuration → System Settings → Servers → Add New Server  
   - **Type:** Proxmox Mail Gateway  
   - **Hostname / IP:** your PMG host  
   - **Username / Password:** PMG user (or Token ID / Token Secret for API Tokens)  
   - **Authentication:** choose Linux PAM, PMG authentication server, or API Tokens (replaces Access Hash)  
   - **Port:** use WHMCS’s standard Port field if you need a custom API port (default 8006).  
   - **Secure:** enable for HTTPS.  
   Test Connection, then save.

4. **Create a product**  
   Setup → Products/Services → Add Product or edit existing  
   - **Module:** Proxmox Mail Gateway  
   - **Module settings:** SMTP Port (e.g. 25), Allow Client Domain Change (Yes/No)  
   Assign the server or server group.

5. **Service domain**  
   Each service must have a **domain** (service domain field or custom field *Domain*) so the module can add it to PMG.

---

## Server Authentication

On the server config page, the **Authentication** dropdown (in place of Access Hash) stores the chosen method. The API client supports:

- **Linux PAM Standard Authentication** – username/password, realm `@pam`
- **Proxmox Mail Gateway authentication server** – username/password, realm `@pmg`
- **API Tokens** – Username = Token ID, Password = Token Secret; header `Authorization: PMGAPIToken=tokenid=secret`

Port for the API is taken from WHMCS server **Port** (e.g. 8006). The server config page does **not** show a custom Port or “Override with Custom Port” UI; use the standard Port field if needed.

---

## Product Options

| Option                     | Type  | Default | Description                                  |
|----------------------------|-------|---------|----------------------------------------------|
| SMTP Port                  | text  | 25      | Shown to clients as the SMTP port to use.   |
| Allow Client Domain Change | yesno | No      | If Yes, client can change their domain.     |

---

## Client Area

For a service using this module, the client sees:

- **Domain** – provisioned domain on PMG  
- **SMTP Host** – server hostname/IP  
- **SMTP Port** – from product option (e.g. 25)  
- **Emails Sent (last 24 hours)** – from PMG statistics  

If **Allow Client Domain Change** is Yes, an **Update Domain** form is shown.

---

## Admin

- **Service view:** Standard WHMCS service details plus custom button **Sync Domain Status** (refreshes/validates domain status).
- **Server config:** Only the Authentication dropdown is customized; Port is not modified on this page.

---

## API Usage

The module uses the PMG API (HTTPS, default port 8006):

- `GET /version` – Test Connection  
- `POST /config/domains` – add domain  
- `DELETE /config/domains/{domain}` – remove domain  
- `GET /statistics/sender` – email count for client area  

Authentication: ticket (username/password) or `PMGAPIToken` header.

---

## Support

- **Homepage:** https://www.nimaalizadehm.com  
- **Support:** https://support.nimaalizadehm.com/  
- **Docs:** https://wiki.nimaalizadehm.com/  

**Author:** Nima Alizadeh

---

## License

Proprietary.
