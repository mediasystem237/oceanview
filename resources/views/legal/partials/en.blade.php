<h2>Publisher</h2>
<p>
    {{ $hotel['name'] }} — {{ $hotel['address'] }}<br>
    Operator: {{ $legal['company_name'] }} — {{ $legal['company_id'] }}<br>
    Publication manager: {{ $legal['publisher'] }}<br>
    Contact: {{ $hotel['email'] }} — {{ $hotel['phone_display'] }}
</p>

<h2>Hosting</h2>
<p>{{ $legal['host'] }}</p>

<h2>Design</h2>
<p>{{ $legal['designer'] }}</p>

<h2>Personal data</h2>

<h3>Data we collect</h3>
<ul>
    <li><strong>Booking request</strong>: name, email, phone number, dates, number of guests, optional message.</li>
    <li><strong>Contact form</strong>: name, email, message.</li>
    <li><strong>On arrival at the property</strong>: nationality, type and number of identity document, for the guest register.</li>
</ul>

<h3>How we use it</h3>
<p>
    This data is only used to handle your request, manage your stay, contact you about it (email, phone, WhatsApp),
    keep the property's accounts and meet its legal obligations. It is never sold or shared with third parties
    and is not used for advertising.
</p>

<h3>Who can access it</h3>
<p>Only authorised staff of the property, through personal password-protected accounts.</p>

<h3>Retention</h3>
<p>
    Booking requests that did not lead to a stay are kept for at most one year. Stay and payment records are kept
    for the period required by applicable legal and accounting obligations.
</p>

<h3>Your rights</h3>
<p>
    In accordance with the Cameroonian regulations on personal data protection, you may ask to access, correct or delete
    your data (within the limits of legal retention obligations) by writing to {{ $hotel['email'] }}.
</p>

<h3>Cookies</h3>
<p>
    The site only uses technical cookies required for it to work (session, form security, language choice).
    No advertising cookies or audience measurement tools are used.
</p>

<p class="text-sm text-base-content/60">Last updated: {{ $updated }}</p>
