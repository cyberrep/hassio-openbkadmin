<?php

namespace OpenBKAdmin\Helper;

use OpenBKAdmin\Config;

/** Address reachable by a physical OpenBeken device, not the add-on itself. */
final class OtaAddress
{
    public static function validHost(string $host): bool
    {
        if (false === filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }
        [$a, $b, $c] = array_map('intval', explode('.', $host));
        // Exclude loopback, unspecified, link-local, multicast/reserved and
        // the conventional Home Assistant Supervisor Docker subnet.
        return $a > 0 && $a !== 127 && $a < 224
            && !($a === 169 && $b === 254)
            && !($a === 172 && $b === 30 && ($c === 32 || $c === 33));
    }

    public static function validPort(string $port): bool
    {
        return ctype_digit($port) && (int) $port >= 1 && (int) $port <= 65535;
    }

    /** Select a connected host interface; prefer the IP used to open the UI. */
    public static function detect(array $server, ?array $interfaces = null): string
    {
        $browserHost = preg_replace('/:\d+$/D', '', trim((string) ($server['HTTP_HOST'] ?? '')));
        $interfaces ??= self::supervisorInterfaces();
        $primary = [];
        $all = [];
        foreach ($interfaces as $interface) {
            if (!is_array($interface) || empty($interface['enabled']) || empty($interface['connected'])) {
                continue;
            }
            foreach (($interface['ipv4']['address'] ?? []) as $cidr) {
                $ip = explode('/', (string) $cidr, 2)[0];
                if (!self::validHost($ip)) {
                    continue;
                }
                $all[$ip] = $ip;
                if (!empty($interface['primary'])) {
                    $primary[$ip] = $ip;
                }
            }
        }
        if (isset($all[$browserHost])) {
            return $browserHost;
        }
        if (count($primary) === 1) {
            return reset($primary);
        }
        if (count($all) === 1) {
            return reset($all);
        }
        // Multiple distinct interfaces without a unique match: don't guess.
        if ($all !== []) {
            return '';
        }
        // mDNS/DNS may resolve a local host in some installations. Keep the
        // result numeric and reject ambiguous or internal addresses.
        if (preg_match('/^[a-z0-9][a-z0-9.-]*\.local$/iD', $browserHost)) {
            $addresses = array_values(array_unique(array_filter(
                @gethostbynamel($browserHost) ?: [], [self::class, 'validHost']
            )));
            if (count($addresses) === 1) {
                return $addresses[0];
            }
        }
        foreach ([$browserHost, (string) ($server['SERVER_ADDR'] ?? '')] as $ip) {
            if (self::validHost($ip)) {
                return $ip;
            }
        }
        return '';
    }

    public static function resolve(Config $config): string
    {
        $host = trim((string) $config->read('ota_server_ip'));
        return self::validHost($host) ? $host : self::detect($_SERVER);
    }

    public static function port(Config $config): string
    {
        $port = trim((string) $config->read('ota_server_port'));
        if (self::validPort($port)) {
            return $port;
        }
        $port = (string) ($_SERVER['SERVER_PORT'] ?? '9542');
        return self::validPort($port) ? $port : '9542';
    }

    public static function supervisorInterfaces(): array
    {
        $token = getenv('SUPERVISOR_TOKEN');
        if (!$token || !function_exists('curl_init')) {
            return [];
        }
        // The token remains server-side; no redirect or user-controlled URL.
        $ch = curl_init('http://supervisor/network/info');
        if ($ch === false) {
            return [];
        }
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => ['Authorization: Bearer '.$token],
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROXY => '',
        ]);
        $body = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($status !== 200 || !is_string($body)) {
            return [];
        }
        $result = json_decode($body, true);
        $interfaces = $result['data']['interfaces'] ?? [];
        return is_array($interfaces) ? $interfaces : [];
    }
}
