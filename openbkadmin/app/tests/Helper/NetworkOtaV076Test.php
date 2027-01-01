<?php

namespace Tests\OpenBKAdmin\Helper;

use OpenBKAdmin\Helper\ScanRange;
use OpenBKAdmin\Helper\NativeLnOtaImage;
use PHPUnit\Framework\TestCase;

require_once dirname(__DIR__, 2).'/lang/network_ota_translations.php';

final class NetworkOtaV076Test extends TestCase
{
    public function testScanRangeUsesActualSubnet(): void
    {
        $interfaces = [
            ['enabled'=>true,'connected'=>true,'primary'=>true,'ipv4'=>['address'=>['192.168.1.100/24']]],
        ];
        self::assertSame(['192.168.1.1','192.168.1.254'], ScanRange::suggest(['HTTP_HOST'=>'127.0.0.1:9542'], '', $interfaces));
        $interfaces[0]['ipv4']['address'] = ['172.16.2.100/23'];
        self::assertSame(['172.16.2.1','172.16.3.254'], ScanRange::suggest([], '', $interfaces));
        $interfaces[0]['ipv4']['address'] = ['192.168.1.100/16'];
        self::assertSame(['192.168.1.1','192.168.1.254'], ScanRange::suggest([], '', $interfaces));
        self::assertFalse(ScanRange::valid('127.0.0.2','127.0.0.254'));
        self::assertTrue(ScanRange::valid('10.0.0.4','10.0.0.80'));
        self::assertSame(['192.168.1.1','192.168.1.254'], ScanRange::suggest(['SERVER_ADDR'=>'127.0.0.1'], '192.168.1.100', []));
        self::assertSame(['',''], ScanRange::suggest(['SERVER_ADDR'=>'127.0.0.1'], '', []));
    }

    public function testLnImageHeaderAndBodyCrc(): void
    {
        $payload = str_repeat('test', 100);
        $header = pack('VvvVVVVVVVV', 2, 1, 0, 1000, strlen($payload), 0, 0, 0, crc32($payload), 0, 0);
        $header = str_pad($header, 252, "\0");
        $header .= pack('V', crc32($header));
        $stream = fopen('php://temp','w+b');
        fwrite($stream, $header.$payload);
        self::assertTrue(NativeLnOtaImage::valid($stream, 256 + strlen($payload)));
        fseek($stream, 300);
        fwrite($stream, 'Z');
        self::assertFalse(NativeLnOtaImage::valid($stream, 256 + strlen($payload)));
        fclose($stream);
        self::assertTrue(NativeLnOtaImage::validFilename('OpenLN882H_1.18.332_OTA.bin'));
        self::assertFalse(NativeLnOtaImage::validFilename('OpenLN882H_1.18.332.bin'));
        self::assertTrue(NativeLnOtaImage::validPlatform('', 'OpenLN882H_1.18.261'));
        self::assertFalse(NativeLnOtaImage::validPlatform('BK7231N', 'OpenBK7231N_1.18.332'));
    }

    public function testTranslations(): void
    {
        foreach (['en','pt_BR','es','de','fr','it','nl','pl','cs','hu','ru','he','zh_TW'] as $language) {
            foreach (['scan_invalid','scan_manual','ln_chip','ln_invalid','ln_incomplete','ln_start','ln_received','ln_failed','ln_reboot_unconfirmed'] as $key) {
                $value = \obkNetworkT($key, $language);
                self::assertNotSame($key, $value);
                if ($language !== 'en') self::assertNotSame(\obkNetworkT($key,'en'), $value);
            }
        }
    }
}
