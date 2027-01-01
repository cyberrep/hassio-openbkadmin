<?php

namespace OpenBKAdmin\Helper;

/** LN882H SDK image_header.py: 256-byte little-endian header; CRC32 of header and body. */
final class NativeLnOtaImage
{
    public static function validFilename(string $name): bool
    {
        return preg_match('/^OpenLN882H_\d+\.\d+\.\d+_OTA\.bin$/iD', $name) === 1;
    }

    public static function validPlatform(string $hardware, string $version): bool
    {
        return preg_match('/(?:^|[^A-Z0-9])(?:OPEN)?LN882H(?:[^A-Z0-9]|$)/i', $hardware.' '.$version) === 1;
    }

    public static function valid($stream, int $size): bool
    {
        if (!is_resource($stream) || $size < 512 || !rewind($stream)) {
            return false;
        }
        try {
            $header = fread($stream, 256);
            if (!is_string($header) || strlen($header) !== 256) {
                return false;
            }
            $type = unpack('V', substr($header, 0, 4))[1];
            if ($type !== 1 && $type !== 2) {
                return false;
            }
            $headerCrc = unpack('V', substr($header, 252, 4))[1];
            if (crc32(substr($header, 0, 252)) !== $headerCrc) {
                return false;
            }
            $bodySize = unpack('V', substr($header, $type === 1 ? 8 : 12, 4))[1];
            $bodyCrc = unpack('V', substr($header, $type === 1 ? 24 : 28, 4))[1];
            if ($bodySize !== $size - 256 || $bodySize <= 0) {
                return false;
            }
            $hash = hash_init('crc32b');
            return hash_update_stream($hash, $stream) === $bodySize
                && hash_final($hash) === sprintf('%08x', $bodyCrc);
        } finally {
            rewind($stream);
        }
    }
}
