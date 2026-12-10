@include('emails.partials.brand-header')

<h1 style="margin:24px 0 12px;color:#173f45;font-size:22px;">Verify your new email address</h1>
<p>Use the verification code below to confirm the new email address for your account:</p>
<p style="display:inline-block;padding:14px 22px;border-radius:8px;background:#eef8fa;color:#07566a;font-size:28px;font-weight:700;letter-spacing:8px;">{{ $code }}</p>
<p>This code expires in 10 minutes. An election administrator must approve the email change after verification.</p>
<p>If you did not request this change, you may ignore this email.</p>
<p style="margin-top:24px;color:#61767a;font-size:12px;">GIVIX · BatStateU ARASOF · CICS</p>
