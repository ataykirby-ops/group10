<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($page_title ?? 'Access Restricted'); ?></title>
    <style>
        body {
            margin: 0;
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(160deg, #f8fafc 0%, #e2e8f0 100%);
            color: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
        }

        .card {
            width: 100%;
            max-width: 620px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            box-shadow: 0 20px 46px rgba(15, 23, 42, 0.12);
            padding: 28px;
        }

        .badge {
            display: inline-block;
            font-size: 11px;
            letter-spacing: 0.08em;
            text-transform: uppercase;
            font-weight: 700;
            color: #92400e;
            background: #fef3c7;
            border: 1px solid #fcd34d;
            border-radius: 999px;
            padding: 4px 10px;
            margin-bottom: 12px;
        }

        h1 {
            margin: 0;
            font-size: 28px;
            line-height: 1.2;
        }

        p {
            margin: 12px 0 0;
            color: #475569;
            line-height: 1.5;
        }

        .actions {
            margin-top: 22px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .btn {
            text-decoration: none;
            border-radius: 10px;
            padding: 10px 14px;
            font-weight: 600;
            font-size: 14px;
            border: 1px solid #cbd5e1;
            color: #1e293b;
            background: #f8fafc;
        }

        .btn.primary {
            border-color: #1d4ed8;
            background: #1d4ed8;
            color: #ffffff;
        }

        .note {
            margin-top: 14px;
            font-size: 13px;
            color: #64748b;
        }
    </style>
</head>
<body>
    <div class="card">
        <span class="badge">Access Restricted</span>
        <h1>No permissions are assigned to your account.</h1>
        <p>
            Your account is active, but it currently has zero RBAC role assignments.
            Contact an administrator and ask them to assign at least one role before accessing modules.
        </p>

        <div class="actions">
            <a class="btn primary" href="<?php echo base_url('logout'); ?>">Sign Out</a>
        </div>

        <div class="note">
            If this is unexpected, ask your administrator to verify your staff role assignments and access rules.
        </div>
    </div>
</body>
</html>
