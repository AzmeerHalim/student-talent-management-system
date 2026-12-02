<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title }} - TalentSys FSKTM</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            padding: 28px 24px;
            text-align: center;
            color: #ffffff;
        }
        .header h1 {
            margin: 0;
            font-size: 20px;
            font-weight: 800;
        }
        .body {
            padding: 32px 28px;
        }
        .greeting {
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 12px;
        }
        .content-box {
            background: #f8fafc;
            border-left: 4px solid #6366f1;
            padding: 16px 20px;
            border-radius: 0 8px 8px 0;
            margin: 20px 0;
            font-size: 14px;
            line-height: 1.6;
            color: #1e293b;
        }
        .cta-btn-container {
            text-align: center;
            margin: 28px 0 10px;
        }
        .cta-btn {
            display: inline-block;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff !important;
            text-decoration: none;
            padding: 12px 28px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
        }
        .footer {
            background: #f1f5f9;
            padding: 20px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>TalentSys Notification</h1>
            <p style="margin: 4px 0 0; font-size: 13px; color: #e0e7ff;">Faculty of Computer Science & Information Technology, UTHM</p>
        </div>
        <div class="body">
            <p class="greeting">Hello {{ $user->name }},</p>
            <p style="font-size: 14px; line-height: 1.6; color: #475569;">
                You have received a new notification from the Talent Management Team:
            </p>
            <div class="content-box">
                {{ $messageText }}
            </div>
            @if($actionUrl)
            <div class="cta-btn-container">
                <a href="{{ $actionUrl }}" class="cta-btn">{{ $actionText ?: 'Open TalentSys Portal' }} →</a>
            </div>
            @endif
        </div>
        <div class="footer">
            <p style="margin: 0;">Universiti Tun Hussein Onn Malaysia (UTHM) • Talent Management System</p>
        </div>
    </div>
</body>
</html>
