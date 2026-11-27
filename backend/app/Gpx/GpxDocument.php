<?php

namespace App\Gpx;

use App\Routing\RoutingException;
use SimpleXMLElement;
use Throwable;

class GpxDocument
{
    /**
     * @return list<array{longitude: float, latitude: float, name: string|null}>
     */
    public static function import(string $xml): array
    {
        $xml = trim($xml);

        if ($xml === '') {
            throw new RoutingException('The GPX file is empty.', 422);
        }

        try {
            $previous = libxml_use_internal_errors(true);
            $document = simplexml_load_string($xml);
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        } catch (Throwable) {
            throw new RoutingException('The GPX file could not be parsed.', 422);
        }

        if (! $document instanceof SimpleXMLElement) {
            throw new RoutingException('The GPX file could not be parsed.', 422);
        }

        $waypoints = self::nodes($document, './/wpt');
        $trackpoints = self::nodes($document, './/trkpt');
        $routepoints = self::nodes($document, './/rtept');

        $points = match (true) {
            count($waypoints) >= 2 => $waypoints,
            count($routepoints) >= 2 => $routepoints,
            count($trackpoints) >= 2 => self::simplify($trackpoints),
            default => [],
        };

        if (count($points) < 2) {
            throw new RoutingException('The GPX file must include at least two points.', 422);
        }

        return $points;
    }

    /**
     * @param  list<array{0: float, 1: float}>  $coordinates
     */
    public static function export(array $coordinates, string $name = 'Bike It List route'): string
    {
        $escaped = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $points = '';

        foreach ($coordinates as $coordinate) {
            $points .= sprintf(
                "    <trkpt lat=\"%.6F\" lon=\"%.6F\"></trkpt>\n",
                $coordinate[1],
                $coordinate[0],
            );
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="Bike It List R&amp;D demo" xmlns="http://www.topografix.com/GPX/1/1">
  <trk>
    <name>{$escaped}</name>
    <trkseg>
{$points}    </trkseg>
  </trk>
</gpx>
XML;
    }

    /**
     * @return list<array{longitude: float, latitude: float, name: string|null}>
     */
    private static function nodes(SimpleXMLElement $document, string $xpath): array
    {
        $nodes = $document->xpath($xpath);

        if (! is_array($nodes)) {
            return [];
        }

        $points = [];

        foreach ($nodes as $node) {
            $lat = (string) $node['lat'];
            $lon = (string) $node['lon'];

            if (! is_numeric($lat) || ! is_numeric($lon)) {
                continue;
            }

            $latitude = (float) $lat;
            $longitude = (float) $lon;

            if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
                continue;
            }

            $name = trim((string) $node->name);

            $points[] = [
                'longitude' => $longitude,
                'latitude' => $latitude,
                'name' => $name !== '' ? $name : null,
            ];
        }

        return $points;
    }

    /**
     * @param  list<array{longitude: float, latitude: float, name: string|null}>  $points
     * @return list<array{longitude: float, latitude: float, name: string|null}>
     */
    private static function simplify(array $points): array
    {
        if (count($points) <= 10) {
            return $points;
        }

        $step = (int) max(1, intdiv(count($points) - 1, 8));
        $simplified = [];

        for ($index = 0; $index < count($points) - 1; $index += $step) {
            $simplified[] = $points[$index];
        }

        $simplified[] = $points[array_key_last($points)];

        return $simplified;
    }
}
