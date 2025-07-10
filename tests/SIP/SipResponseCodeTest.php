<?php

namespace Protolyze\Tests\SIP;

use PHPUnit\Framework\TestCase;
use Protolyze\SIP\SipResponseCode;

class SipResponseCodeTest extends TestCase
{
    public function testValidSipResponseCodes()
    {
        $this->assertTrue(SipResponseCode::isValid(200));
        $this->assertTrue(SipResponseCode::isValid(404));
        $this->assertTrue(SipResponseCode::isValid(603));

        $this->assertFalse(SipResponseCode::isValid(999)); // Inexistant
    }

    public function testCategoryReturnsCorrectValue()
    {
        $this->assertEquals('1xx - Réponses Provisoires', SipResponseCode::TRYING->getCategory());
        $this->assertEquals('2xx - Réponses de Succès', SipResponseCode::OK->getCategory());
        $this->assertEquals('4xx - Erreurs Client', SipResponseCode::BAD_REQUEST->getCategory());
        $this->assertEquals('5xx - Erreurs Serveur', SipResponseCode::SERVICE_UNAVAILABLE->getCategory());
    }
}
