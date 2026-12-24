<section class="panel finder" data-finder="{{ route('admin.settings.company') }}" data-custom="{{ route('admin.resource.create', 'custom-gateways') }}">
    <div class="company">{{ icon('credit-card', 24) }}<div><small>Payment company</small><b data-name>Paste the API address, its name shows here</b></div><em class="pill" data-mode hidden></em></div>
    <label class="f"><span>API address from the payment company</span><input type="url" data-url placeholder="https://..." autocomplete="off" maxlength="500"></label>
    <p class="muted" data-say>The boxes for the merchant ID and password open below. You can also open a company from the list yourself.</p>
</section>
