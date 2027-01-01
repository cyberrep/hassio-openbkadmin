<?php

namespace OpenBKAdmin\Helper;

final class ScanRange
{
    public static function valid(string $from, string $to): bool
    {
        if (!OtaAddress::validHost($from) || !OtaAddress::validHost($to)) {
            return false;
        }
        $start = ip2long($from);
        $end = ip2long($to);
        return $end >= $start && $end - $start < IpHelper::MAX_IPS;
    }

    /** When no valid range was saved, use the host subnet (bounded to 1024 IPs). */
    public static function suggest(array $server, string $manualHost = '', ?array $interfaces = null): array
    {
        $interfaces ??= OtaAddress::supervisorInterfaces();
        $host = OtaAddress::detect($server, $interfaces);
        if (!OtaAddress::validHost($host)) {
            $host = $manualHost;
        }
        if (!OtaAddress::validHost($host)) {
            return ['', ''];
        }
        // Without a netmask, suggest only the /24 surrounding the known IP.
        $prefix = 24;
        foreach ($interfaces as $interface) {
            if (empty($interface['enabled']) || empty($interface['connected'])) {
                continue;
            }
            foreach (($interface['ipv4']['address'] ?? []) as $cidr) {
                $parts = explode('/', (string) $cidr, 2);
                if ($parts[0] === $host && isset($parts[1]) && ctype_digit($parts[1])) {
                    $prefix = (int) $parts[1];
                    break 2;
                }
            }
        }
        if ($prefix < 0 || $prefix > 30) {
            return ['', ''];
        }
        // A larger LAN needs a manually selected subrange; suggest a /24.
        if ($prefix < 22) {
            $prefix = 24;
        }
        $size = 2 ** (32 - $prefix);
        $network = intdiv(ip2long($host), $size) * $size;
        $from = long2ip($network + 1);
        $to = long2ip($network + $size - 2);
        return self::valid($from, $to) ? [$from, $to] : ['', ''];
    }
}
