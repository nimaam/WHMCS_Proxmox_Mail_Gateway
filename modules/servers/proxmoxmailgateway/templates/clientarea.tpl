{if $error_message}
    <div class="alert alert-danger">{$error_message|escape}</div>
{else}
    {if $action_message}
        <div class="alert alert-success">{$action_message|escape}</div>
    {/if}

    <div class="card">
        <div class="card-header">
            <strong>Proxmox Mail Gateway Details</strong>
        </div>
        <div class="card-body">
            <table class="table table-striped">
                <tr>
                    <th style="width: 40%;">Domain</th>
                    <td>{$domain|escape}</td>
                </tr>
                <tr>
                    <th>SMTP Host</th>
                    <td>{$smtp_host|escape}</td>
                </tr>
                <tr>
                    <th>SMTP Port</th>
                    <td>{$smtp_port|escape}</td>
                </tr>
                <tr>
                    <th>Emails Sent (last 24 hours)</th>
                    <td>{$email_sent_count|escape}</td>
                </tr>
            </table>
        </div>
    </div>

    {if $can_edit_domain}
        <div class="card mt-3">
            <div class="card-header">
                <strong>Update Domain</strong>
            </div>
            <div class="card-body">
                <form method="post" action="{$modulelink|escape}">
                    <input type="hidden" name="token" value="{$token|escape}">
                    <input type="hidden" name="pmg_action" value="update-domain">
                    <div class="form-group">
                        <label for="new_domain">New Domain</label>
                        <input
                            id="new_domain"
                            name="new_domain"
                            type="text"
                            class="form-control"
                            value="{$domain|escape}"
                            required
                        >
                    </div>
                    <button type="submit" class="btn btn-primary mt-2">Save</button>
                </form>
            </div>
        </div>
    {/if}
{/if}

