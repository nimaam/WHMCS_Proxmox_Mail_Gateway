<?php

declare(strict_types=1);

if (!defined("WHMCS")) {
    exit("This file cannot be accessed directly");
}

$pmgAuthDropdownScript = static function (array $vars): string {
    $filename = (string) ($vars["filename"] ?? "");
    $base = strtolower(basename($filename));
    $base = preg_replace('/\.php$/', '', $base);
    if ($base !== "configservers") {
        return "";
    }

    // Run on any configservers view (add/edit/list); action can vary by WHMCS version
    return <<<'HTML'
<!-- PMG Server Config: Authentication dropdown only (no port on this page) -->
<script>
(function () {
    var mgPmg_restore = null;
    var mgPmg_selectAdded = false;
    var MODULE_TYPE = "proxmoxmailgateway";
    var AUTH_OPTIONS = [
        "Linux PAM Standard Authentication",
        "Proxmox Mail Gateway authentication server",
        "API Tokens"
    ];
    function normAuth(v){ return (v||"").toString().toLowerCase().replace(/[\s_]+/g,""); }

    function getTypeSelect() {
        return document.querySelector("#inputServerType") || document.querySelector("#inputType") || document.querySelector('select[name="type"]');
    }

    function findAccessHashRow() {
        var typeEl = getTypeSelect();
        if (!typeEl) return null;
        var table = typeEl.closest ? typeEl.closest("table") : (function () {
            var p = typeEl.parentNode;
            while (p && p.tagName !== "TABLE") p = p.parentNode;
            return p;
        })();
        if (!table) return null;
        var rows = table.querySelectorAll("tr");
        for (var i = 0; i < rows.length; i++) {
            var row = rows[i];
            var text = (row.textContent || "").toLowerCase();
            var hasAccessHash = row.querySelector("[name=\"accesshash\"]") || text.indexOf("access hash") !== -1;
            if (hasAccessHash) return row;
        }
        return null;
    }

    function findAccessHashRowByIndex() {
        var typeEl = getTypeSelect();
        if (!typeEl) return null;
        var tbody = typeEl.closest ? typeEl.closest("tbody") : (function () {
            var p = typeEl.parentNode;
            while (p && p.tagName !== "TBODY") p = p.parentNode;
            return p;
        })();
        if (!tbody) return null;
        var rows = tbody.querySelectorAll("tr");
        return rows.length > 3 ? rows[3] : null;
    }

    function addSelectFallback() {
        var field = document.querySelector("textarea[name=\"accesshash\"], input[name=\"accesshash\"]");
        if (!field || document.getElementById("pmgAuthenticationSelect")) return false;
        var currentVal = (field.value || "").trim();
        var wrap = field.closest("div") || field.closest("td") || field.parentNode;
        if (!wrap) return false;
        var label = wrap.parentNode && (wrap.parentNode.querySelector("label") || wrap.previousElementSibling);
        if (label && label.textContent) label.textContent = "Authentication";
        field.setAttribute("data-pmg-original-name", "accesshash");
        field.style.display = "none";
        field.removeAttribute("name");
        var select = document.createElement("select");
        select.name = "accesshash";
        select.id = "pmgAuthenticationSelect";
        select.className = field.className || "form-control";
        AUTH_OPTIONS.forEach(function (opt) {
            var o = document.createElement("option");
            o.value = opt;
            o.textContent = opt;
            if (currentVal && normAuth(currentVal) === normAuth(opt)) o.selected = true;
            select.appendChild(o);
        });
        if (!currentVal) select.value = AUTH_OPTIONS[0];
        field.parentNode.insertBefore(select, field.nextSibling);
        mgPmg_selectAdded = true;
        return true;
    }

    function addSelect() {
        var row = findAccessHashRow() || findAccessHashRowByIndex();
        if (row) {
            var cells = row.querySelectorAll("td");
            if (cells.length >= 2) {
                var valueCell = cells[1];
                var inputOrTextarea = valueCell.querySelector("textarea[name=\"accesshash\"], input[name=\"accesshash\"]");
                var currentVal = inputOrTextarea ? (inputOrTextarea.value || "").trim() : "";

                if (document.getElementById("pmgAuthenticationSelect")) return true;

                mgPmg_restore = { labelHtml: cells[0].innerHTML, valueHtml: valueCell.innerHTML };
                cells[0].textContent = "Authentication";

                var select = document.createElement("select");
                select.name = "accesshash";
                select.id = "pmgAuthenticationSelect";
                select.className = "form-control select-inline";
                AUTH_OPTIONS.forEach(function (opt) {
                    var o = document.createElement("option");
                    o.value = opt;
                    o.textContent = opt;
                    if (currentVal && normAuth(currentVal) === normAuth(opt)) o.selected = true;
                    select.appendChild(o);
                });
                if (!currentVal) select.value = AUTH_OPTIONS[0];

                valueCell.innerHTML = "";
                valueCell.appendChild(select);
                mgPmg_selectAdded = true;
                return true;
            }
        }
        return addSelectFallback();
    }

    function removeSelect() {
        var sel = document.getElementById("pmgAuthenticationSelect");
        if (!sel) { mgPmg_selectAdded = false; return; }
        if (mgPmg_restore) {
            var row = findAccessHashRow() || findAccessHashRowByIndex();
            if (row) {
                var cells = row.querySelectorAll("td");
                if (cells.length >= 2) {
                    cells[0].innerHTML = mgPmg_restore.labelHtml;
                    cells[1].innerHTML = mgPmg_restore.valueHtml;
                }
            }
            mgPmg_restore = null;
        } else {
            var field = document.querySelector("[data-pmg-original-name=\"accesshash\"]");
            if (field) {
                field.style.display = "";
                field.name = "accesshash";
                field.value = sel.value;
                field.removeAttribute("data-pmg-original-name");
            }
            var label = field && (field.closest("div") && field.closest("div").parentNode && field.closest("div").parentNode.querySelector("label"));
            if (label) label.textContent = "Access Hash";
            sel.remove();
        }
        mgPmg_selectAdded = false;
    }

    function run() {
        var typeEl = getTypeSelect();
        if (!typeEl) return;

        var typeVal = (typeEl.value || "").toLowerCase();
        if (typeVal === MODULE_TYPE) {
            addSelect();
        } else {
            if (mgPmg_selectAdded) removeSelect();
        }

        if (!typeEl.hasAttribute("data-pmg-bound")) {
            typeEl.setAttribute("data-pmg-bound", "1");
            typeEl.addEventListener("change", function () {
                var v = (this.value || "").toLowerCase();
                if (v === MODULE_TYPE) {
                    addSelect();
                } else {
                    if (mgPmg_selectAdded) removeSelect();
                }
            });
        }
    }

    function init() {
        run();
        setTimeout(run, 300);
        setTimeout(run, 1000);
    }

    if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", init);
    } else {
        init();
    }
})();
</script>
HTML;
};

add_hook("AdminAreaFooterOutput", 1, $pmgAuthDropdownScript);
