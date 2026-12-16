<!DOCTYPE html>
<html>
<body style="margin:0; padding:0; background-color:#f4f4f5; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding: 32px 0;">
    <tr>
      <td align="center">
        <table role="presentation" width="480" cellpadding="0" cellspacing="0" style="background:#ffffff; border-radius:12px; padding:32px;">
          <tr>
            <td style="font-size:18px; font-weight:600; color:#18181b; padding-bottom:16px;">
              {{ $organizationName }} Support
            </td>
          </tr>
          <tr>
            <td style="font-size:15px; color:#3f3f46; line-height:1.6; padding-bottom:24px;">
              Use the button below to sign in to your support portal. This link works once and expires in 15 minutes.
            </td>
          </tr>
          <tr>
            <td style="padding-bottom:24px;">
              <a href="{{ $link }}" style="display:inline-block; background:#2563eb; color:#ffffff; text-decoration:none; font-size:14px; font-weight:600; padding:10px 20px; border-radius:8px;">
                Sign in
              </a>
            </td>
          </tr>
          <tr>
            <td style="font-size:13px; color:#71717a; line-height:1.6;">
              Or copy this link into your browser:<br>
              <a href="{{ $link }}" style="color:#2563eb; word-break:break-all;">{{ $link }}</a>
            </td>
          </tr>
          <tr>
            <td style="font-size:12px; color:#a1a1aa; padding-top:16px;">
              If you didn't request this, you can safely ignore this email.
            </td>
          </tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>
