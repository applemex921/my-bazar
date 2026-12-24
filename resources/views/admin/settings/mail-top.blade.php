@if ($ways)
<div class="note good">{{ icon('mail', 19) }}<div><b>Email is working.</b> It goes out through: {{ collect($ways)->map(fn ($way) => App\Services\ShopMailer::WAYS[$way])->implode(', then ') }}. If one way fails, the next one is tried. Press <b>Send test email</b> after every change.</div></div>
@else
<div class="note warn">{{ icon('mail', 19) }}<div><b>This shop runs on your own computer, and a home computer cannot send email by itself.</b> You need no SMTP: set up the free <b>Gmail script</b> below (about 5 minutes, the steps are on this page). After the shop is live on a hosting, email also goes out by itself from your domain.</div></div>
@endif
