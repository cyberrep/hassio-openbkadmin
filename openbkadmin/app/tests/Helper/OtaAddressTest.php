<?php

namespace Tests\OpenBKAdmin\Helper;

use OpenBKAdmin\Helper\OtaAddress;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/lang/ota_address_translations.php';

final class OtaAddressTest extends TestCase
{
    public function testRejectsUnusableAddresses(): void
    {
        foreach (['', '127.0.0.1', '127.44.1.3', 'localhost', '0.0.0.0', '::1', '169.254.2.3', '172.30.32.8', '172.30.33.50', '224.0.0.1', '192.168.1.7:9542', 'http://192.168.1.7'] as $address) {
            self::assertFalse(OtaAddress::validHost($address), $address);
        }
        foreach (['192.168.1.100', '10.0.0.5', '172.16.0.100', '172.30.10.5'] as $address) {
            self::assertTrue(OtaAddress::validHost($address), $address);
        }
    }

    public function testDetectsLanWhenWebAccessIsLocalhost(): void
    {
        $interfaces = [
            ['enabled'=>true, 'connected'=>true, 'primary'=>false, 'ipv4'=>['address'=>['172.30.33.10/23']]],
            ['enabled'=>true, 'connected'=>true, 'primary'=>true, 'ipv4'=>['address'=>['192.168.1.100/24']]],
        ];
        self::assertSame('192.168.1.100', OtaAddress::detect(['HTTP_HOST'=>'127.0.0.1:9542'], $interfaces));
    }

    public function testDirectAddressAndAmbiguousInterfaces(): void
    {
        $interfaces = [
            ['enabled'=>true, 'connected'=>true, 'primary'=>false, 'ipv4'=>['address'=>['192.168.1.100/24']]],
            ['enabled'=>true, 'connected'=>true, 'primary'=>false, 'ipv4'=>['address'=>['10.0.0.5/24']]],
        ];
        self::assertSame('10.0.0.5', OtaAddress::detect(['HTTP_HOST'=>'10.0.0.5:9542'], $interfaces));
        self::assertSame('', OtaAddress::detect(['HTTP_HOST'=>'localhost:9542'], $interfaces));
        self::assertSame('172.16.0.100', OtaAddress::detect(['HTTP_HOST'=>'172.16.0.100:9542'], []));
        self::assertSame('', OtaAddress::detect(['HTTP_HOST'=>'localhost', 'SERVER_ADDR'=>'127.0.0.1'], []));
    }

    public function testValidatesPorts(): void
    {
        self::assertTrue(OtaAddress::validPort('9542'));
        foreach (['', '0', '65536', '9a', '9542/'] as $port) {
            self::assertFalse(OtaAddress::validPort($port));
        }
    }

    public function testAllLanguagesHaveOtaTranslations(): void
    {
        foreach (['en','pt_BR','es','de','fr','it','nl','pl','cs','hu','ru','he','zh_TW'] as $language) {
            foreach (['title','hint','invalid_host','invalid_port','not_detected'] as $key) {
                $translation = \obkOtaT($key, $language);
                self::assertNotSame($key, $translation);
                if ($language !== 'en') {
                    self::assertNotSame(\obkOtaT($key, 'en'), $translation);
                }
            }
        }
    }
}
