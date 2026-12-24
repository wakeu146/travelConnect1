<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;background:#f4f7f6;font-family:Arial,sans-serif;color:#173042;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#f4f7f6;padding:32px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;background:#ffffff;border:1px solid #e4e9ed;border-radius:16px;overflow:hidden;">
                    <tr>
                        <td style="padding:28px 32px;border-bottom:1px solid #e4e9ed;">
                            <strong style="font-size:18px;letter-spacing:-0.02em;color:#172c3b;">TravelConnect</strong>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:36px 32px;">
                            <p style="margin:0 0 10px;font-size:12px;font-weight:700;letter-spacing:0.12em;text-transform:uppercase;color:#db6a4d;">Announcement</p>
                            <h1 style="margin:0 0 18px;font-size:28px;line-height:1.25;color:#172c3b;">{{ $title }}</h1>
                            <div style="font-size:16px;line-height:1.75;color:#435c69;white-space:pre-wrap;">{{ $announcementBody }}</div>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:20px 32px;background:#f7f9fa;border-top:1px solid #e4e9ed;font-size:12px;line-height:1.6;color:#697987;">
                            This message was sent by TravelConnect.<br>
                            <span>{{ $travelConnectDescription }}</span>
                            <br>
                            <a href="{{ $websiteUrl }}" style="color:#345c70;">Visit TravelConnect</a>
                            <span aria-hidden="true"> · </span>
                            <a href="{{ $contactUrl }}" style="color:#345c70;">Contact support</a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
