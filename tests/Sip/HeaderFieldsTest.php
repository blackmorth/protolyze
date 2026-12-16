<?php

declare(strict_types=1);

namespace Protolyze\Tests\Sip;

use PHPUnit\Framework\TestCase;
use Protolyze\Sip\HeaderFields;
use Protolyze\Sip\NameAddress;
use Protolyze\Sip\Via;

final class HeaderFieldsTest extends TestCase
{
    public function testListSplitIgnoresCommasInQuotesAndAngles(): void
    {
        self::assertSame(
            ['"Doe, John" <sip:j@example.com;a=1,2>;tag=x', '<sip:k@example.com>'],
            HeaderFields::splitList('"Doe, John" <sip:j@example.com;a=1,2>;tag=x , <sip:k@example.com>')
        );
    }

    public function testParametersAfterTheAddressOnly(): void
    {
        self::assertSame(['tag' => 'x', 'lr' => ''], HeaderFields::parameters('"A;b" <sip:a@example.com;transport=tcp>;tag=x;LR'));
    }

    public function testViaWithSpacesAroundSlashes(): void
    {
        $via = Via::parse('SIP / 2.0 / tcp Client.Example.com:5061 ;received=10.0.0.1; branch=z9hG4bKx');

        self::assertNotNull($via);
        self::assertSame('TCP', $via->transport);
        self::assertSame('client.example.com:5061', $via->sentBy);
        self::assertSame('z9hG4bKx', $via->branch);
        self::assertTrue($via->hasRfc3261Branch());
        self::assertFalse(Via::parse('SIP/2.0/UDP old.example.com;branch=1')?->hasRfc3261Branch());
        self::assertNull(Via::parse('garbage'));
    }

    public function testAddrSpecWithoutAnglesKeepsTagOutOfTheUri(): void
    {
        $address = NameAddress::parse('sip:Bob@Example.com;tag=7');

        self::assertSame('sip:Bob@Example.com', $address->uri);
        self::assertSame('7', $address->tag);
        self::assertSame('bob@example.com', NameAddress::parse('"Bob" <sips:bob@example.com:5061;transport=tls?x=y>')->addressOfRecord());
    }
}
