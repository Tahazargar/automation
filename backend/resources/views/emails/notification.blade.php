<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <title>{{ $heading }}</title>
</head>
<body style="font-family: Tahoma, Arial, sans-serif; background: #f8fafc; padding: 24px;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 24px;">
        <h1 style="font-size: 18px; color: #1e293b; margin: 0 0 16px;">{{ $heading }}</h1>
        <ul style="margin: 0; padding: 0 16px 0 0; color: #334155; line-height: 1.9;">
            @foreach ($lines as $line)
                <li>{{ $line }}</li>
            @endforeach
        </ul>
        <p style="margin-top: 24px; font-size: 12px; color: #94a3b8;">پلتفرم خزش</p>
    </div>
</body>
</html>
