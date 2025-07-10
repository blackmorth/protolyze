<?php

namespace Protolyze\Tests\SIP;

use PHPUnit\Framework\TestCase;
use Protolyze\SIP\SipMethod;

class SipMethodTest extends TestCase
{
    /**
     * Teste que toutes les méthodes SIP standards sont correctement définies
     */
    public function testAllStandardSipMethodsAreDefined(): void
    {
        $standardMethods = [
            'INVITE', 'ACK', 'BYE', 'CANCEL', 'OPTIONS', 'REGISTER',
            'PRACK', 'SUBSCRIBE', 'NOTIFY', 'PUBLISH', 'INFO', 'REFER',
            'MESSAGE', 'UPDATE',
        ];

        foreach ($standardMethods as $method) {
            $this->assertTrue(SipMethod::isValid($method));
            $this->assertInstanceOf(SipMethod::class, SipMethod::tryFrom($method));
        }
    }

    /**
     * Teste la méthode isValid avec des valeurs valides
     */
    public function testIsValidWithValidMethods(): void
    {
        $this->assertTrue(SipMethod::isValid('INVITE'));
        $this->assertTrue(SipMethod::isValid('ACK'));
        $this->assertTrue(SipMethod::isValid('BYE'));
        $this->assertTrue(SipMethod::isValid('NOTIFY'));
    }

    /**
     * Teste la méthode isValid avec des valeurs invalides
     */
    public function testIsValidWithInvalidMethods(): void
    {
        $this->assertFalse(SipMethod::isValid('INVALID_METHOD'));
        $this->assertFalse(SipMethod::isValid('invite'));  // sensible à la casse
        $this->assertFalse(SipMethod::isValid(''));
        $this->assertFalse(SipMethod::isValid('GET'));  // méthode HTTP, pas SIP
    }

    /**
     * Teste la méthode fromStringOrFail avec des valeurs valides
     */
    public function testFromStringOrFailWithValidMethods(): void
    {
        $this->assertSame(SipMethod::INVITE, SipMethod::fromStringOrFail('INVITE'));
        $this->assertSame(SipMethod::ACK, SipMethod::fromStringOrFail('ACK'));
        $this->assertSame(SipMethod::BYE, SipMethod::fromStringOrFail('BYE'));
        $this->assertSame(SipMethod::NOTIFY, SipMethod::fromStringOrFail('NOTIFY'));
    }

    /**
     * Teste que fromStringOrFail lève une exception pour des valeurs invalides
     */
    public function testFromStringOrFailWithInvalidMethod(): void
    {
        $this->expectException(\ValueError::class);
        SipMethod::fromStringOrFail('INVALID_METHOD');
    }

    /**
     * Teste que fromStringOrFail lève une exception pour une chaîne vide
     */
    public function testFromStringOrFailWithEmptyString(): void
    {
        $this->expectException(\ValueError::class);
        SipMethod::fromStringOrFail('');
    }

    /**
     * Teste que les enums sont utilisables comme chaînes
     */
    public function testEnumToString(): void
    {
        $this->assertSame('INVITE', SipMethod::INVITE->value);
        $this->assertSame('ACK', SipMethod::ACK->value);
        $this->assertSame('BYE', SipMethod::BYE->value);
    }
}
