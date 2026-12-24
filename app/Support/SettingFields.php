<?php

namespace App\Support;

/**
 * Every setting an admin can change, by tab: [key, label, type, rules, help, options for a select].
 * "heading" is only a title between fields. On the gateways page its key names the company.
 * "secret" and "secret-text" values are stored encrypted and never shown again.
 */
class SettingFields
{
    /** Boxes that are ticked until an admin says otherwise. */
    public const ON = ['map_enabled', 'map_ask', 'cod_enabled', 'bkash_enabled', 'nagad_enabled', 'rocket_enabled', 'bank_enabled', 'online_enabled', 'mail_server', 'sitemap_images', 'phone_bar', 'phone_bar_home', 'phone_bar_menu', 'phone_bar_search', 'phone_bar_cart', 'phone_bar_account', 'phone_cart_tab', 'phone_menu_account', 'phone_added_pop'];

    /** @return list<array{key: string, title: ?string, help: string, fields: array}> the fields of one tab under their headings */
    public static function groups(string $tab): array
    {
        $groups = [];
        foreach (self::tabs()[$tab][2] as $field) {
            if ($field[2] === 'heading') {
                $groups[] = ['key' => $field[0], 'title' => $field[1], 'help' => $field[4], 'fields' => []];

                continue;
            }
            $groups = $groups ?: [['key' => '', 'title' => null, 'help' => '', 'fields' => []]];
            $groups[count($groups) - 1]['fields'][] = $field;
        }

        return $groups;
    }

    public static function tabs(): array
    {
        $text = ['nullable', 'string', 'max:250'];
        $money = ['nullable', 'numeric', 'min:0', 'max:9999999'];
        $name = ['nullable', 'string', 'max:60'];
        $version = ['nullable', 'regex:/^\d+(\.\d+){0,3}$/'];
        $wallet = ['Personal' => 'Personal', 'Agent' => 'Agent', 'Merchant' => 'Merchant'];
        $pattern = ['nullable', 'string', 'max:120', 'regex:/\{name\}/'];
        $code = ['nullable', 'regex:/^[A-Za-z0-9_=-]+$/', 'max:120'];
        $color = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];

        return [
            'general' => ['Shop', 'store', [
                ['site_name', 'Shop name', 'text', ['required', 'string', 'max:60'], ''],
                ['logo', 'Logo', 'image', [], 'Wide picture, about 300 × 120. PNG with no background looks best.'],
                ['favicon', 'Browser tab icon', 'image', [], 'Square picture'],
                ['about', 'Short text about the shop', 'textarea', ['nullable', 'string', 'max:500'], 'Shown in the footer'],
                ['copyright', 'Copyright line', 'text', $text, ''],
                ['color_main', 'Main colour (buttons, prices)', 'color', $color, ''],
                ['color_dark', 'Dark colour (menu bar)', 'color', $color, ''],
            ]],
            'contact' => ['Contact', 'phone', [
                ['phone', 'Phone', 'text', $text, 'Used for "Call For Order"'],
                ['whatsapp', 'WhatsApp number', 'text', ['nullable', 'regex:/^[0-9+ -]{8,20}$/'], 'With country code, like 8801XXXXXXXXX'],
                ['messenger', 'Messenger link', 'text', ['nullable', 'url:https', 'max:255'], 'Like https://m.me/your-page. Shown in the phone menu.'],
                ['email', 'Email', 'text', ['nullable', 'email', 'max:150'], ''],
                ['address', 'Address', 'text', $text, ''],
                ['facebook', 'Facebook link', 'text', $text, ''],
                ['twitter', 'X (Twitter) link', 'text', $text, ''],
                ['instagram', 'Instagram link', 'text', $text, ''],
                ['play_store', 'Google Play link', 'text', $text, ''],
                ['app_store', 'App Store link', 'text', $text, ''],
                ['chat_title', 'Chat box greeting', 'text', $text, ''],
                ['chat_text', 'Chat box second line', 'text', $text, ''],
            ]],
            'delivery' => ['Orders & delivery', 'truck', [
                ['home_district', 'Your district', 'district', ['required', 'string', 'max:60'], 'Customers here pay the inside charge'],
                ['shipping_inside', 'Delivery charge inside (৳)', 'number', $money, ''],
                ['shipping_outside', 'Delivery charge outside (৳)', 'number', $money, ''],
                ['free_shipping_over', 'Free delivery from (৳)', 'number', $money, 'Empty or 0 = never free'],
                ['days_inside', 'Delivery days inside', 'number', ['nullable', 'integer', 'between:0,60'], ''],
                ['days_outside', 'Delivery days outside', 'number', ['nullable', 'integer', 'between:0,60'], ''],
                ['order_prefix', 'Order number starts with', 'text', ['nullable', 'alpha_num:ascii', 'max:6'], ''],
                ['low_stock', 'Warn when stock is at or below', 'number', ['nullable', 'integer', 'between:0,10000'], ''],
                ['fraud_high_value', 'Check first orders above (৳)', 'number', $money, 'Adds to the fake-order score'],
                ['referral_percent', 'Referral points (% of order)', 'number', ['nullable', 'numeric', 'between:0,100'], ''],
            ]],
            'payment' => ['Payment', 'credit-card', [
                ['', 'Cash', 'heading', [], ''],
                ['cod_enabled', 'Cash On Delivery', 'checkbox', [], ''],
                ['', 'bKash', 'heading', [], 'The customer sends money to your number, writes the TrxID and can add the receipt. You check it on the order page.'],
                ['bkash_enabled', 'Show bKash at checkout', 'checkbox', [], ''],
                ['bkash_number', 'Your bKash number', 'text', ['nullable', 'string', 'max:20'], 'Without a number it shows as "Not available now"'],
                ['bkash_type', 'Kind of bKash account', 'select', ['nullable', 'in:Personal,Agent,Merchant'], '', $wallet],
                ['', 'Nagad', 'heading', [], ''],
                ['nagad_enabled', 'Show Nagad at checkout', 'checkbox', [], ''],
                ['nagad_number', 'Your Nagad number', 'text', ['nullable', 'string', 'max:20'], 'Without a number it shows as "Not available now"'],
                ['nagad_type', 'Kind of Nagad account', 'select', ['nullable', 'in:Personal,Agent,Merchant'], '', $wallet],
                ['', 'Rocket', 'heading', [], ''],
                ['rocket_enabled', 'Show Rocket at checkout', 'checkbox', [], ''],
                ['rocket_number', 'Your Rocket number', 'text', ['nullable', 'string', 'max:20'], 'Rocket numbers have 12 digits. Without a number it shows as "Not available now"'],
                ['rocket_type', 'Kind of Rocket account', 'select', ['nullable', 'in:Personal,Agent,Merchant'], '', $wallet],
                ['', 'Bank transfer', 'heading', [], 'Add as many bank accounts and cards as you like in Bank accounts & cards. The customer picks one, sends the money and uploads the receipt as a PDF or photo.'],
                ['bank_enabled', 'Show Bank Transfer at checkout', 'checkbox', [], ''],
                ['bank_note', 'Extra note for bank customers', 'textarea', ['nullable', 'string', 'max:1000'], 'Optional. Each line becomes a paragraph under your accounts.'],
            ]],
            'gateways' => ['Payment gateways', 'wallet', [
                ['ssl', 'SSLCommerz', 'heading', [], 'Cards, bKash, Nagad, Rocket and net banking. The store ID and store password come from SSLCommerz.'],
                ['online_enabled', 'Use SSLCommerz', 'checkbox', [], ''],
                ['ssl_store_id', 'SSLCommerz store ID', 'text', $text, ''],
                ['ssl_store_password', 'SSLCommerz store password', 'secret', $text, ''],
                ['ssl_live', 'SSLCommerz takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['eps', 'EPS', 'heading', [], 'Easy Payment System. All five values come from EPS after you sign up as a merchant.'],
                ['eps_enabled', 'Use EPS', 'checkbox', [], ''],
                ['eps_label', 'Name at checkout', 'text', $name, 'Empty = EPS'],
                ['eps_merchant_id', 'EPS merchant ID', 'text', $text, ''],
                ['eps_store_id', 'EPS store ID', 'text', $text, ''],
                ['eps_username', 'EPS username', 'text', $text, ''],
                ['eps_password', 'EPS password', 'secret', $text, ''],
                ['eps_hash_key', 'EPS hash key', 'secret', $text, ''],
                ['eps_live', 'EPS takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['bkash_online', 'bKash online', 'heading', [], 'The customer pays on the bKash page and the order is marked as paid by itself. Needs a bKash merchant account with Tokenized Checkout.'],
                ['bkash_online_enabled', 'Use bKash online', 'checkbox', [], ''],
                ['bkash_online_label', 'Name at checkout', 'text', $name, 'Empty = bKash online'],
                ['bkash_app_key', 'bKash app key', 'text', $text, ''],
                ['bkash_app_secret', 'bKash app secret', 'secret', $text, ''],
                ['bkash_username', 'bKash username', 'text', $text, ''],
                ['bkash_password', 'bKash password', 'secret', $text, ''],
                ['bkash_live', 'bKash takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['shurjopay', 'shurjoPay', 'heading', [], ''],
                ['shurjopay_enabled', 'Use shurjoPay', 'checkbox', [], ''],
                ['shurjopay_label', 'Name at checkout', 'text', $name, 'Empty = shurjoPay'],
                ['shurjopay_username', 'shurjoPay username', 'text', $text, ''],
                ['shurjopay_password', 'shurjoPay password', 'secret', $text, ''],
                ['shurjopay_prefix', 'shurjoPay order prefix', 'text', ['nullable', 'alpha_num:ascii', 'max:5'], 'shurjoPay tells you which letters to use'],
                ['shurjopay_live', 'shurjoPay takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['aamarpay', 'aamarPay', 'heading', [], ''],
                ['aamarpay_enabled', 'Use aamarPay', 'checkbox', [], ''],
                ['aamarpay_label', 'Name at checkout', 'text', $name, 'Empty = aamarPay'],
                ['aamarpay_store_id', 'aamarPay store ID', 'text', $text, ''],
                ['aamarpay_signature', 'aamarPay signature key', 'secret', $text, ''],
                ['aamarpay_live', 'aamarPay takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['nagad_online', 'Nagad online', 'heading', [], 'The customer pays on the Nagad page. Nagad gives you a merchant ID and two keys. Paste each key as one piece.'],
                ['nagad_online_enabled', 'Use Nagad online', 'checkbox', [], ''],
                ['nagad_online_label', 'Name at checkout', 'text', $name, 'Empty = Nagad online'],
                ['nagad_online_merchant_id', 'Nagad merchant ID', 'text', $text, ''],
                ['nagad_online_public_key', 'Nagad payment gateway public key', 'secret-text', ['nullable', 'string', 'max:5000'], ''],
                ['nagad_online_private_key', 'Your merchant private key', 'secret-text', ['nullable', 'string', 'max:5000'], ''],
                ['nagad_online_live', 'Nagad takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['paystation', 'PayStation', 'heading', [], 'Cards, bKash, Nagad, Rocket and Upay. Needs only a merchant ID and a password.'],
                ['paystation_enabled', 'Use PayStation', 'checkbox', [], ''],
                ['paystation_label', 'Name at checkout', 'text', $name, 'Empty = PayStation'],
                ['paystation_merchant_id', 'PayStation merchant ID', 'text', $text, ''],
                ['paystation_password', 'PayStation password', 'secret', $text, ''],
                ['paystation_live', 'PayStation takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['portpos', 'PortPos', 'heading', [], 'Cards, mobile wallets and net banking. It was called PortWallet before.'],
                ['portpos_enabled', 'Use PortPos', 'checkbox', [], ''],
                ['portpos_label', 'Name at checkout', 'text', $name, 'Empty = PortPos'],
                ['portpos_app_key', 'PortPos app key', 'text', $text, ''],
                ['portpos_secret_key', 'PortPos secret key', 'secret', $text, ''],
                ['portpos_live', 'PortPos takes real money (off = sandbox test)', 'checkbox', [], ''],

                ['uddoktapay', 'UddoktaPay', 'heading', [], 'Runs on your own payment address. Copy the API address and the API key from your UddoktaPay panel.'],
                ['uddoktapay_enabled', 'Use UddoktaPay', 'checkbox', [], ''],
                ['uddoktapay_label', 'Name at checkout', 'text', $name, 'Empty = UddoktaPay'],
                ['uddoktapay_url', 'UddoktaPay API address', 'text', ['nullable', 'url:https', 'max:250'], 'Like https://pay.yourshop.com/api/checkout-v2'],
                ['uddoktapay_key', 'UddoktaPay API key', 'secret', $text, ''],
            ]],
            'mail' => ['Email', 'mail', [
                ['', 'Sender', 'heading', [], 'Used by every way below.'],
                ['mail_from_name', 'Name the customer sees', 'text', ['nullable', 'string', 'max:100'], 'Empty = the shop name'],
                ['mail_from', 'Send from this address', 'text', ['nullable', 'email', 'max:150'], 'Brevo needs one that you verified there. Empty = chosen by itself.'],

                ['google', 'Gmail script (free, no SMTP)', 'heading', [], 'Works from your own computer and from a live site. The steps are on the right side of this page.'],
                ['mail_google_url', 'Web app address of the script', 'text', ['nullable', 'regex:~^https://script\.google\.com/(a/)?macros/\S+/exec$~'], 'Starts with https://script.google.com and ends with /exec'],

                ['brevo', 'Brevo API (free, no SMTP)', 'heading', [], 'A free Brevo account gives you an API key. Verify the "Send from" address in Brevo first.'],
                ['mail_brevo_key', 'Brevo API key', 'secret', $text, 'Starts with xkeysib-'],

                ['server', 'Hosting server (free, by itself)', 'heading', [], 'On a live site the email goes out from your own domain without any setup. It cannot work on a home computer.'],
                ['mail_server', 'Let the hosting server send email', 'checkbox', [], 'Used when the other ways are empty or fail'],

                ['smtp', 'SMTP mailbox (if you have one)', 'heading', [], 'Not needed when one of the ways above works.'],
                ['mail_host', 'SMTP server', 'text', ['nullable', 'required_with:mail_username', 'regex:/^[A-Za-z0-9.-]+$/', 'max:150'], 'Gmail: smtp.gmail.com. For a hosting mailbox it is often mail.yourshop.com.'],
                ['mail_security', 'Security', 'select', ['nullable', 'in:tls,ssl,none'], '', ['tls' => 'TLS (port 587)', 'ssl' => 'SSL (port 465)', 'none' => 'None']],
                ['mail_port', 'Port', 'number', ['nullable', 'integer', 'between:1,65535'], '587 with TLS, 465 with SSL'],
                ['mail_username', 'Username', 'text', ['nullable', 'string', 'max:150'], 'Most often the full email address'],
                ['mail_password', 'Password', 'secret', $text, 'For Gmail: the 16-letter App Password, not your normal password'],
            ]],
            'login' => ['Login, OTP & SMS', 'key-round', [
                ['', 'Login with a code (OTP)', 'heading', [], 'Off: customers register and log in with email and password only. On: the mobile number box shows too, and a code goes to the phone by SMS.'],
                ['otp_enabled', 'OTP login is on', 'checkbox', [], 'Needs the SMS gateway below'],
                ['', 'SMS gateway', 'heading', [], 'Paste the API address from your SMS company. Its name shows here by itself. Then write the API key and the Sender ID.'],
                ['sms_url', 'SMS API address', 'text', ['nullable', 'regex:~^https?://\S+$~i', 'max:500'], 'Like https://bulksmsbd.net/api/smsapi'],
                ['sms_key', 'API key', 'secret', ['nullable', 'string', 'max:500'], 'Some companies call it token'],
                ['sms_sender', 'Sender ID', 'text', ['nullable', 'string', 'max:60'], 'The number or name your SMS company approved for you'],
                ['sms_user', 'Username or client ID', 'text', ['nullable', 'string', 'max:150'], 'Only a few companies ask for it. Leave it empty otherwise.'],
                ['reset_sms', 'Send the "forgotten password" code by SMS too', 'checkbox', [], 'Goes to the mobile number of the account. People can then also ask with their number. Every SMS costs money.'],
                ['advanced', 'SMS company with its own format', 'heading', [], 'Only when the test SMS does not arrive. Fill it as your SMS company describes. You can use {key}, {sender}, {phone} for 8801XXXXXXXXX, {phone_local} for 01XXXXXXXXX and {message}.'],
                ['sms_method', 'How to send', 'select', ['nullable', 'in:get,form,json'], '', ['get' => 'GET (all in the address)', 'form' => 'POST, form data', 'json' => 'POST, JSON']],
                ['sms_body', 'Data to send with POST', 'textarea', ['nullable', 'string', 'max:2000'], 'Form: api_key={key}&number={phone}&message={message}   JSON: {"api_key":"{key}","number":"{phone}","message":"{message}"}'],
                ['sms_auth', 'Authorization header', 'secret', $text, 'Only if your SMS company asks for it, like Bearer ABC'],
                ['sms_success', 'Text in a good answer', 'text', ['nullable', 'string', 'max:100'], 'Some companies answer "OK" even for an error. Write a word that is only in a good answer, like 202 or success. Empty = do not check.'],
                ['', 'Google login', 'heading', [], ''],
                ['google_client_id', 'Google client ID', 'text', $text, 'From Google Cloud Console'],
                ['google_client_secret', 'Google client secret', 'secret', $text, ''],
            ]],
            'map' => ['Map & location', 'map-pin', [
                ['map_enabled', 'Customers may share their location', 'checkbox', [], 'You then see on the order from where it was placed. Sharing is always the choice of the customer.'],
                ['map_ask', 'Ask once after login and after creating an account', 'checkbox', [], 'The customer can press Skip'],
                ['google_maps_key', 'Google Maps API key', 'text', ['nullable', 'regex:/^[A-Za-z0-9_-]{20,80}$/'], 'Optional. Without it a simple Google map shows the place. With it the customer can move the pin, and the address is filled in. Turn on Maps JavaScript API and Geocoding API, and limit the key to your website address.'],
            ]],
            'phone' => ['Phone view', 'smartphone', [
                ['', 'Bar at the bottom of the screen', 'heading', [], 'Only on phones. The words on it are in Words on the shop.'],
                ['phone_bar', 'Show the bar', 'checkbox', [], ''],
                ['phone_bar_home', 'Home', 'checkbox', [], ''],
                ['phone_bar_menu', 'Menu', 'checkbox', [], ''],
                ['phone_bar_cart', 'Cart', 'checkbox', [], ''],
                ['phone_bar_search', 'Search', 'checkbox', [], ''],
                ['phone_bar_account', 'Account', 'checkbox', [], ''],
                ['phone_bar_color', 'Colour of the bar', 'color', $color, 'Until you save this page it follows the main colour'],
                ['phone_bar_text', 'Colour of its words and icons', 'color', $color, ''],
                ['', 'Top of the page', 'heading', [], ''],
                ['phone_search', 'Search box always open', 'checkbox', [], 'Off = it opens with Search in the bar'],
                ['phone_links', 'Track Order and Account beside the cart', 'checkbox', [], ''],
                ['phone_categories', 'Row of categories', 'checkbox', [], ''],
                ['', 'Side menu', 'heading', [], 'Its categories are in Menus, Main menu. Its Quick Links are in Menus, Phone menu.'],
                ['phone_menu_account', 'Box with "Hello there!"', 'checkbox', [], ''],
                ['phone_contacts', 'Call, WhatsApp and Messenger at the end', 'checkbox', [], 'Each one shows when its number or link is filled in Settings, Contact.'],
                ['', 'Cart', 'heading', [], ''],
                ['phone_cart_tab', 'Cart with the total at the right edge', 'checkbox', [], ''],
                ['phone_added_pop', 'Cart picture in the middle after Add To Cart', 'checkbox', [], ''],
                ['', 'Product page and checkout', 'heading', [], ''],
                ['phone_stock', 'Show "In stock"', 'checkbox', [], '"Out of stock" always shows'],
                ['phone_wish', 'Show the Wishlist button', 'checkbox', [], ''],
                ['phone_map', 'Let customers share their location at checkout', 'checkbox', [], 'Also needs Settings, Map & location'],
                ['', 'Product boxes', 'heading', [], ''],
                ['phone_columns', 'Products side by side', 'select', ['nullable', 'in:1,2,3'], '', ['2' => '2', '1' => '1 (large)', '3' => '3 (small)']],
                ['', 'Pictures and sections', 'heading', [], 'Each banner can have its own picture for phones (Banners), and each part of the home page can be hidden on phones (Home page).'],
            ]],
            'app' => ['App & web view', 'smartphone', [
                ['', 'Android app', 'heading', [], 'For the app you will make later. It opens your shop in a web view and reads the values on this page.'],
                ['app_name', 'App name', 'text', $name, 'Empty = the shop name'],
                ['app_web_url', 'Address the app opens', 'text', ['nullable', 'url:https,http', 'max:250'], 'Empty = this website'],
                ['app_version', 'Newest app version', 'text', $version, 'Like 1.0.0'],
                ['app_min_version', 'Oldest version that still works', 'text', $version, 'Older apps are asked to update'],
                ['app_apk_url', 'APK download link', 'text', ['nullable', 'url:https,http', 'max:500'], 'Where the APK file is, for example in your hosting'],
                ['app_button', 'Show the APK download button at the bottom of the website', 'checkbox', [], 'Shows only when there is an APK link'],
                ['app_notice', 'Notice inside the app', 'textarea', ['nullable', 'string', 'max:500'], ''],
                ['app_paused', 'App is closed for repair', 'checkbox', [], 'Only the app sees this. The website stays open.'],
            ]],
            'seo' => ['SEO', 'search', [
                ['', 'Home page', 'heading', [], ''],
                ['seo_title', 'Home page title', 'text', ['nullable', 'string', 'max:100'], '30 to 65 letters'],
                ['seo_description', 'Home page description', 'textarea', ['nullable', 'string', 'max:300'], '110 to 165 letters'],
                ['seo_keywords', 'Keywords of the shop', 'textarea', ['nullable', 'string', 'max:500'], 'With commas between them. Used on every page that has none of its own. Google itself does not rank by this field, so also use these words in your titles and texts.'],
                ['seo_image', 'Share image', 'image', [], 'Shown when a link is shared on Facebook, 1200 × 630'],

                ['', 'Titles made by themselves', 'heading', [], 'For everything that has no SEO title of its own. {name} is the product or page, {shop} is the shop, {price} is the price of a product.'],
                ['seo_title_product', 'Products', 'text', $pattern, 'Empty = {name} | {shop}. Good for Bangladesh: {name} Price in Bangladesh | {shop}'],
                ['seo_title_category', 'Categories', 'text', $pattern, 'Empty = {name} | {shop}'],
                ['seo_title_brand', 'Brands', 'text', $pattern, 'Empty = {name} | {shop}'],
                ['seo_title_page', 'Pages and articles', 'text', $pattern, 'Empty = {name} | {shop}'],

                ['', 'What search engines may read', 'heading', [], ''],
                ['seo_noindex', 'Hide the whole site from Google', 'checkbox', [], 'Turn on only while you are still building'],
                ['robots_extra', 'More lines for robots.txt', 'textarea', ['nullable', 'string', 'max:3000'], 'Optional, like Disallow: /page/old'],
                ['sitemap_images', 'Product pictures in the sitemap', 'checkbox', [], 'Helps Google Images find them'],
                ['indexnow', 'Tell Bing and Yandex about changes at once', 'checkbox', [], 'Uses IndexNow, free. Works only on the live site. Google does not take part and reads the sitemap.'],

                ['', 'Prove the site is yours', 'heading', [], 'Only the code inside content="...". You can also paste the whole line, the code is taken out of it.'],
                ['google_verification', 'Google Search Console', 'text', $code, ''],
                ['bing_verification', 'Bing Webmaster', 'text', $code, ''],
                ['yandex_verification', 'Yandex Webmaster', 'text', $code, ''],
                ['pinterest_verification', 'Pinterest', 'text', $code, ''],
                ['facebook_verification', 'Facebook domain', 'text', $code, ''],

                ['', 'Your business for Google', 'heading', [], 'Sent to Google as shop data (schema.org) on every page.'],
                ['biz_type', 'Kind of shop', 'select', ['nullable', 'in:'.implode(',', array_keys(Seo::SHOP_TYPES))], '', Seo::SHOP_TYPES],
                ['biz_street', 'Street address', 'text', $text, 'Empty = the address from Contact'],
                ['biz_city', 'City', 'text', $name, ''],
                ['biz_postcode', 'Post code', 'text', ['nullable', 'string', 'max:12'], ''],
                ['biz_lat', 'Latitude', 'text', ['nullable', 'numeric', 'between:-90,90'], 'Press long on your shop in Google Maps to see both numbers'],
                ['biz_lng', 'Longitude', 'text', ['nullable', 'numeric', 'between:-180,180'], ''],
                ['biz_hours', 'Opening hours', 'text', ['nullable', 'regex:/^((Mo|Tu|We|Th|Fr|Sa|Su)(-(Mo|Tu|We|Th|Fr|Sa|Su))? \d\d:\d\d-\d\d:\d\d(, )?)+$/', 'max:200'], 'Like Sa-Th 10:00-20:00'],
                ['biz_price', 'Price level', 'text', ['nullable', 'string', 'max:20'], 'Like ৳৳'],
                ['biz_profiles', 'Your other profiles', 'textarea', ['nullable', 'string', 'max:1500'], 'One link per line: YouTube, TikTok, LinkedIn. Facebook, X and Instagram come from Contact.'],
                ['twitter_site', 'X (Twitter) name', 'text', ['nullable', 'regex:/^@?\w{1,30}$/'], 'Like @myshop'],

                ['', 'Search Console numbers in this panel', 'heading', [], ''],
                ['gsc_property', 'Search Console property', 'text', ['nullable', 'regex:~^(sc-domain:|https?://).+~', 'max:200'], 'Like sc-domain:yourshop.com or https://yourshop.com/'],
                ['gsc_credentials', 'Service account file (JSON text)', 'secret-json', ['nullable', 'json', 'max:10000'], 'Paste the whole JSON file. Add its client_email as a user in Search Console.'],

                ['', 'Measuring and other codes', 'heading', [], ''],
                ['ga_id', 'Google Analytics ID', 'text', ['nullable', 'regex:/^G-[A-Z0-9]+$/'], 'Like G-XXXXXXX'],
                ['gtm_id', 'Google Tag Manager ID', 'text', ['nullable', 'regex:/^GTM-[A-Z0-9]+$/'], 'Like GTM-XXXXXXX'],
                ['pixel_id', 'Facebook Pixel ID', 'text', ['nullable', 'digits_between:5,25'], ''],
                ['head_code', 'Other code for the head of every shop page', 'code', ['nullable', 'string', 'max:10000'], 'For anything else a company asks you to paste in the head. Paste only code from a company you trust, because it can read what customers type.'],
            ]],
        ];
    }
}
