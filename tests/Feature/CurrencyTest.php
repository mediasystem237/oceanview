<?php

namespace Tests\Feature;

use App\Support\Currency;
use Tests\TestCase;

class CurrencyTest extends TestCase
{
    public function test_eur_uses_the_fixed_parity(): void
    {
        $this->assertSame(1.0, Currency::convert(655.957, Currency::EUR));
        $this->assertSame('45,73 €', Currency::format(Currency::convert(30000, Currency::EUR), 'EUR', 'fr'));
    }

    public function test_usd_requires_a_rate(): void
    {
        config(['hotel.usd_rate' => null]);
        $this->assertNull(Currency::convert(30000, Currency::USD));
        $this->assertSame([Currency::XAF, Currency::EUR], Currency::available());

        config(['hotel.usd_rate' => 600]);
        $this->assertSame(50.0, Currency::convert(30000, Currency::USD));
        $this->assertContains(Currency::USD, Currency::available());
        $this->assertSame('≈ 50,00 $', Currency::secondary(30000, Currency::USD));
    }

    public function test_xaf_has_no_secondary_amount(): void
    {
        $this->assertNull(Currency::secondary(30000, Currency::XAF));
        $this->assertNull(Currency::secondary(null, Currency::EUR));
    }

    public function test_query_parameter_is_remembered_in_session(): void
    {
        $this->get('/?devise=eur');
        $this->assertSame('EUR', session(Currency::SESSION_KEY));

        $this->get('/');
        $this->assertSame('EUR', Currency::selected());
    }

    public function test_invalid_or_unavailable_currency_is_ignored(): void
    {
        config(['hotel.usd_rate' => null]);

        $this->get('/?devise=USD');
        $this->assertNull(session(Currency::SESSION_KEY));

        $this->get('/?devise=<script>');
        $this->assertSame(Currency::XAF, Currency::selected());
    }
}
