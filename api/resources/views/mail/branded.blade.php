<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $title }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #0b0b0d;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="width: 100%; background-color: #0b0b0d; padding: 24px 0;">
    <tr>
      <td align="center">
        <table role="presentation" cellpadding="0" cellspacing="0" style="width: 100%; max-width: 600px;">
          <tr>
            <td style="padding: 0 16px 20px;">
              <span style="display: inline-block; width: 10px; height: 26px; background-color: #d7ff1e; transform: skewX(-18deg); vertical-align: middle; margin-right: 10px;"></span>
              <span style="font-family: 'Arial Narrow', Impact, sans-serif; font-style: italic; font-weight: 900; font-size: 28px; text-transform: uppercase; letter-spacing: 0.04em; color: #d7ff1e;">{{ $appName }}</span>
            </td>
          </tr>
          <tr>
            <td style="background-color: #17171b; padding: 32px;">
              <span style="display: inline-block; background-color: #0b0b0d; color: #d7ff1e; padding: 5px 12px; font-family: Arial, sans-serif; font-size: 11px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase;">{{ $kicker }}</span>
              <h1 style="margin: 18px 0 20px; font-family: 'Arial Narrow', Impact, sans-serif; font-style: italic; font-weight: 900; font-size: 40px; line-height: 1; text-transform: uppercase; color: #ffffff;">{{ $title }}</h1>
              @foreach ($lines as $line)
                <p style="margin: 0 0 14px; font-family: Arial, sans-serif; font-size: 15px; line-height: 1.6; color: #d4d7dd;">{{ $line }}</p>
              @endforeach
              @if ($action)
                <table role="presentation" cellpadding="0" cellspacing="0" style="margin-top: 26px;">
                  <tr>
                    <td style="background-color: {{ $alert ? '#ff4d1f' : '#d7ff1e' }}; padding: 14px 26px;">
                      <a href="{{ $action['url'] }}" style="font-family: 'Arial Narrow', Impact, sans-serif; font-size: 18px; font-weight: 700; text-transform: uppercase; text-decoration: none; color: #0b0b0d; display: block;">{{ $action['label'] }}</a>
                    </td>
                  </tr>
                </table>
              @endif
            </td>
          </tr>
          <tr>
            <td style="padding: 20px 16px; font-family: Arial, sans-serif; font-size: 12px; color: #8f94a0;">
              {{ $appName }} &middot; {{ config('app.url') }}
              @if ($unsubscribeUrl)
                <br><a href="{{ $unsubscribeUrl }}" style="color: #8f94a0; text-decoration: underline;">Unsubscribe from these emails</a>
              @endif
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
