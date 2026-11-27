<?php

namespace App\Routing;

final class EncodedPolyline
{
    /**
     * Decode an encoded polyline into GeoJSON [longitude, latitude] pairs.
     *
     * @return list<array{0: float, 1: float}>
     */
    public static function decode(string $encoded, int $precision = 6): array
    {
        if ($encoded === '' || $precision < 1) {
            throw new RoutingException('The routing provider returned invalid route geometry.', 502);
        }

        $coordinates = [];
        $index = 0;
        $latitude = 0;
        $longitude = 0;
        $length = strlen($encoded);
        $factor = 10 ** $precision;

        while ($index < $length) {
            $latitude += self::nextDelta($encoded, $index, $length);
            $longitude += self::nextDelta($encoded, $index, $length);
            $coordinates[] = [$longitude / $factor, $latitude / $factor];
        }

        if (count($coordinates) < 2) {
            throw new RoutingException('The routing provider returned invalid route geometry.', 502);
        }

        return $coordinates;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $lngLatPairs
     */
    public static function encode(array $lngLatPairs, int $precision = 6): string
    {
        $output = '';
        $previousLatitude = 0;
        $previousLongitude = 0;
        $factor = 10 ** $precision;

        foreach ($lngLatPairs as $pair) {
            $latitude = (int) round($pair[1] * $factor);
            $longitude = (int) round($pair[0] * $factor);
            $output .= self::encodeDelta($latitude - $previousLatitude);
            $output .= self::encodeDelta($longitude - $previousLongitude);
            $previousLatitude = $latitude;
            $previousLongitude = $longitude;
        }

        return $output;
    }

    private static function nextDelta(string $encoded, int &$index, int $length): int
    {
        $result = 0;
        $shift = 0;

        do {
            if ($index >= $length) {
                throw new RoutingException('The routing provider returned invalid route geometry.', 502);
            }

            $byte = ord($encoded[$index++]) - 63;
            $result |= ($byte & 0x1F) << $shift;
            $shift += 5;
        } while ($byte >= 0x20);

        return ($result & 1) ? ~($result >> 1) : ($result >> 1);
    }

    private static function encodeDelta(int $value): string
    {
        $value = $value < 0 ? ~($value << 1) : ($value << 1);
        $output = '';

        while ($value >= 0x20) {
            $output .= chr((0x20 | ($value & 0x1F)) + 63);
            $value >>= 5;
        }

        return $output.chr($value + 63);
    }
}
