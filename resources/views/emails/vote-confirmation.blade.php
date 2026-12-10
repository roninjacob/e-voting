@include('emails.partials.brand-header')

<h1 style="margin:24px 0 12px;color:#173f45;font-size:22px;">Thank you for voting.</h1>

<p>Your ballot for <strong>{{ $electionTitle }}</strong> has been received successfully.</p>

<p><strong>Confirmation reference:</strong> {{ $receiptReference }}</p>
<p><strong>Submitted on:</strong> {{ $submittedAt }}</p>

<p>To protect ballot secrecy, this email does not include the candidates you selected.</p>
<p>Please keep this message for your records and do not share your confirmation reference.</p>

<p style="margin-top:24px;color:#61767a;font-size:12px;">GIVIX · BatStateU ARASOF · CICS</p>
