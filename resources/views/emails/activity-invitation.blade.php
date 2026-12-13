<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Event Invitation - TalentSys FSKTM</title>
    <style>
        body {
            margin: 0;
            padding: 0;
            background-color: #f8fafc;
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #334155;
            -webkit-font-smoothing: antialiased;
        }
        .container {
            max-width: 600px;
            margin: 30px auto;
            background: #ffffff;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05), 0 2px 4px -2px rgba(0, 0, 0, 0.05);
            border: 1px solid #e2e8f0;
        }
        .header {
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            padding: 32px 24px;
            text-align: center;
            color: #ffffff;
        }
        .header h1 {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: -0.02em;
        }
        .header p {
            margin: 6px 0 0;
            font-size: 13px;
            color: #e0e7ff;
        }
        .badge-invite {
            display: inline-block;
            background: rgba(255, 255, 255, 0.2);
            backdrop-filter: blur(8px);
            padding: 4px 12px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            margin-bottom: 10px;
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
        .intro {
            font-size: 14px;
            line-height: 1.6;
            color: #475569;
            margin-bottom: 24px;
        }
        .card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 24px;
        }
        .card-title {
            font-size: 17px;
            font-weight: 800;
            color: #1e1b4b;
            margin: 0 0 14px 0;
        }
        .detail-row {
            display: flex;
            margin-bottom: 10px;
            font-size: 13px;
        }
        .detail-label {
            width: 140px;
            color: #64748b;
            font-weight: 600;
        }
        .detail-val {
            color: #0f172a;
            font-weight: 600;
            flex: 1;
        }
        .talents-container {
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px dashed #cbd5e1;
        }
        .talent-tag {
            display: inline-block;
            background: #ede9fe;
            color: #6d28d9;
            padding: 3px 10px;
            border-radius: 9999px;
            font-size: 11px;
            font-weight: 700;
            margin: 2px 4px 2px 0;
        }
        .cta-btn-container {
            text-align: center;
            margin: 30px 0 20px;
        }
        .cta-btn {
            display: inline-block;
            background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);
            color: #ffffff !important;
            text-decoration: none;
            padding: 13px 32px;
            border-radius: 10px;
            font-weight: 700;
            font-size: 14px;
            box-shadow: 0 4px 10px rgba(79, 70, 229, 0.3);
        }
        .footer {
            background: #f1f5f9;
            padding: 20px 24px;
            text-align: center;
            font-size: 12px;
            color: #64748b;
            border-top: 1px solid #e2e8f0;
        }
        .footer a {
            color: #4f46e5;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <span class="badge-invite">{{ $matched ? '✨ Talent Match Invitation' : 'Activity Invitation' }}</span>
            <h1>TalentSys FSKTM</h1>
            <p>Faculty of Computer Science & Information Technology, UTHM</p>
        </div>

        <!-- Body -->
        <div class="body">
            <p class="greeting">Hello {{ $user->name }},</p>
            <p class="intro">
                {{ $matched ? 'Your profile skills or interests match this activity.' : 'You have been invited to join this activity.' }}
            </p>

            <!-- Event Card -->
            <div class="card">
                <div class="card-title">{{ $activity->activity_name }}</div>

                <div class="detail-row">
                    <span class="detail-label">📅 Date:</span>
                    <span class="detail-val">{{ \Carbon\Carbon::parse($activity->activity_date)->format('l, d F Y') }}</span>
                </div>

                @if($activity->registration_deadline)
                <div class="detail-row">
                    <span class="detail-label">⏰ Register By:</span>
                    <span class="detail-val" style="color: #dc2626;">{{ \Carbon\Carbon::parse($activity->registration_deadline)->format('d M Y') }}</span>
                </div>
                @endif

                <div class="detail-row">
                    <span class="detail-label">🏛️ Organizer:</span>
                    <span class="detail-val">{{ $activity->organizer }}</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">📍 Location:</span>
                    <span class="detail-val">{{ $activity->location ?: 'FSKTM, UTHM' }}</span>
                </div>

                <div class="detail-row">
                    <span class="detail-label">🏆 Activity Level:</span>
                    <span class="detail-val" style="text-transform: capitalize;">{{ $activity->activity_level }} Level</span>
                </div>

                @if(!empty($activity->required_talents))
                <div class="talents-container">
                    <div style="font-size: 11px; color: #64748b; font-weight: 700; margin-bottom: 6px; text-transform: uppercase;">
                        Skills and interests for this activity
                    </div>
                    <div>
                        @foreach($activity->required_talents as $talent)
                            <span class="talent-tag">{{ $talent }}</span>
                        @endforeach
                    </div>
                </div>
                @endif
            </div>

            <!-- CTA -->
            <div class="cta-btn-container">
                <a href="{{ $activityUrl }}" class="cta-btn">View Event & Register Now →</a>
            </div>

            <p style="font-size: 12px; color: #94a3b8; text-align: center; margin-top: 15px;">
                Can't click the button? Copy and paste this link into your browser:<br>
                <a href="{{ $activityUrl }}" style="color: #4f46e5; word-break: break-all;">{{ $activityUrl }}</a>
            </p>
        </div>

        <!-- Footer -->
        <div class="footer">
            <p style="margin: 0 0 6px 0; font-weight: 600;">FSKTM Student Talent & Achievement Management System</p>
            <p style="margin: 0;">Universiti Tun Hussein Onn Malaysia (UTHM), 86400 Parit Raja, Batu Pahat, Johor</p>
        </div>
    </div>
</body>
</html>
