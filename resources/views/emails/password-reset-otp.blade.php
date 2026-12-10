@include('emails.partials.brand-header')

<h1 style="margin:24px 0 12px;color:#173f45;font-size:22px;">Reset your password</h1>
<p>Use this verification code to set a new password for your CICS E-Voting account:</p>
<p style="display:inline-block;padding:14px 22px;border-radius:8px;background:#eef8fa;color:#07566a;font-size:28px;font-weight:700;letter-spacing:8px;">{{ $code }}</p>
<p>This code expires in 10 minutes. If you did not request a password reset, you can ignore this email.</p>
<p style="margin-top:24px;color:#61767a;font-size:12px;">GIVIX &middot; BatStateU ARASOF &middot; CICS</p>
