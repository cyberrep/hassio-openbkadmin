<?php

namespace OpenBKAdmin\Helper;

use OpenBKAdmin\Config;
use RuntimeException;

require_once dirname(__DIR__, 2).'/lang/ota_address_translations.php';

class OtaHelper
{
    private const FIRMWARE_PATH = 'data/firmwares/';

    public function __construct(private Config $config, private string $baseUrl)
    {
    }

    public function getFirmwareUrl(string $firmware): string
    {
        return $this->getOtaServer().basename($firmware);
    }

    private function getOtaServer(): string
    {
        $host = OtaAddress::resolve($this->config);
        if (!OtaAddress::validHost($host)) {
            throw new RuntimeException(\obkOtaT('not_detected'));
        }
        return sprintf(
            'http://%s:%s%s%s',
            $host,
            OtaAddress::port($this->config),
            $this->baseUrl,
            self::FIRMWARE_PATH,
        );
    }
}
