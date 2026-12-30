<?php

namespace Tests\Feature\WhatsAppNotification;

use App\Modules\WhatsAppNotification\Services\PhoneNumberService;
use App\Modules\WhatsAppNotification\Services\WhatsAppUrlBuilder;
use InvalidArgumentException;
use Tests\TestCase;

class PhoneAndUrlTest extends TestCase
{
    private PhoneNumberService $phones;

    private WhatsAppUrlBuilder $urls;

    protected function setUp(): void
    {
        parent::setUp();

        $this->phones = app(PhoneNumberService::class);
        $this->urls = app(WhatsAppUrlBuilder::class);
    }

    public function test_indonesian_numbers_are_normalized_to_e164_digits(): void
    {
        $this->assertSame('6281234567890', $this->phones->normalize('081234567890'));
        $this->assertSame('6281234567890', $this->phones->normalize('0812-3456-7890'));
        $this->assertSame('6281234567890', $this->phones->normalize('+62 812 3456 7890'));
        $this->assertSame('6281234567890', $this->phones->normalize('(62) 812.3456.7890'));
        $this->assertSame('6281234567890', $this->phones->normalize('81234567890'));
        $this->assertSame('6281234567890', $this->phones->normalize('006281234567890'));
    }

    public function test_international_e164_number_is_accepted_without_indonesian_rewrite(): void
    {
        $this->assertSame('14155552671', $this->phones->normalize('+1 (415) 555-2671'));
        $this->assertSame('6591234567', $this->phones->normalize('+65 9123 4567'));
    }

    public function test_empty_invalid_letter_and_wrong_length_numbers_are_rejected(): void
    {
        $this->assertNull($this->phones->normalize(null));
        $this->assertNull($this->phones->normalize(''));
        $this->assertNull($this->phones->normalize('   '));
        $this->assertNull($this->phones->normalize('abc'));
        $this->assertNull($this->phones->normalize('0812abc7890'));
        $this->assertNull($this->phones->normalize('0812'));
        $this->assertNull($this->phones->normalize('081234'));
        $this->assertNull($this->phones->normalize('+62 123'));
        $this->assertNull($this->phones->normalize('621234567890'));
        $this->assertNull($this->phones->normalize('081234567890123456789'));

        $this->assertFalse($this->phones->isValid('0812'));
        $this->assertTrue($this->phones->isValid('081234567890'));
        $this->assertSame('-', $this->phones->display('invalid'));
        $this->assertSame('+6281234567890', $this->phones->display('081234567890'));
    }

    public function test_normalized_validation_rejects_plus_spaces_and_unnormalized_values(): void
    {
        $this->assertTrue($this->phones->isValidNormalized('6281234567890'));
        $this->assertFalse($this->phones->isValidNormalized('+6281234567890'));
        $this->assertFalse($this->phones->isValidNormalized('081234567890'));
        $this->assertFalse($this->phones->isValidNormalized('62 81234567890'));
        $this->assertFalse($this->phones->isValidNormalized('abc'));
        $this->assertFalse($this->phones->isValidNormalized(''));
    }

    public function test_click_to_chat_url_is_https_and_encodes_newlines_and_special_characters(): void
    {
        $message = "Halo Asesi,\n\nJadwal uji: 10-01-2027 & lokasi = TUK #1? (Mohon hadir)\nTerima kasih!";
        $url = $this->urls->build('6281234567890', $message);

        $this->assertStringStartsWith('https://wa.me/6281234567890?text=', $url);
        $this->assertStringNotContainsString("\n", $url);
        $this->assertStringNotContainsString(' ', $url);
        $this->assertStringContainsString('%0A%0A', $url);
        $this->assertStringContainsString('%26', $url);
        $this->assertStringContainsString('%3D', $url);
        $this->assertStringContainsString('%23', $url);
        $this->assertStringContainsString('%3F', $url);

        $query = parse_url($url, PHP_URL_QUERY);
        parse_str((string) $query, $parsed);
        $this->assertSame($message, $parsed['text']);
    }

    public function test_url_builder_normalizes_crlf_and_trims_message(): void
    {
        $url = $this->urls->build('6281234567890', "  Baris satu\r\nBaris dua\rBaris tiga  ");

        $this->assertStringContainsString(rawurlencode("Baris satu\nBaris dua\nBaris tiga"), $url);
    }

    public function test_url_builder_rejects_invalid_recipient_or_empty_message(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->urls->build('081234567890', 'Halo');
    }

    public function test_url_builder_rejects_empty_message(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->urls->build('6281234567890', "   \n  ");
    }

    public function test_build_or_null_returns_null_for_invalid_inputs(): void
    {
        $this->assertNull($this->urls->buildOrNull(null, 'Halo'));
        $this->assertNull($this->urls->buildOrNull('6281234567890', ''));
        $this->assertNull($this->urls->buildOrNull('081234567890', 'Halo'));
        $this->assertNotNull($this->urls->buildOrNull('6281234567890', 'Halo'));
    }
}
