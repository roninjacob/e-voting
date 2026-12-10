@include('emails.partials.brand-header')

<h1 style="margin:24px 0 12px;color:#173f45;font-size:22px;">Reset your password</h1>
<p>We received a request to reset the password for your CICS E-Voting account.</p>
<p style="margin:24px 0;">
    <a href="{{ $url }}" style="display:inline-block;padding:12px 22px;border-radius:7px;background:#167d86;color:#ffffff;font-weight:700;text-decoration:none;">Set a new password</a>
</p>
<p>This secure link expires in {{ $expireMinutes }} minutes and can only be used once.</p>
<p>If you did not request this change, you may ignore this email. Your current password will remain active.</p>
<p style="margin-top:24px;color:#61767a;font-size:12px;">GIVIX · BatStateU ARASOF · CICS</p>
