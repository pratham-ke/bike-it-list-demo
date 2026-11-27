<?php

namespace Tests\Unit;

use App\Routing\EncodedPolyline;
use PHPUnit\Framework\TestCase;

class EncodedPolylineTest extends TestCase
{
    public function test_decode_returns_geojson_longitude_latitude_order(): void
    {
        $points = [
            [-0.1278000, 51.5074000],
            [-1.2577000, 51.7520000],
        ];

        $decoded = EncodedPolyline::decode(EncodedPolyline::encode($points, 6), 6);

        $this->assertCount(2, $decoded);
        $this->assertEqualsWithDelta(-0.1278, $decoded[0][0], 0.000001);
        $this->assertEqualsWithDelta(51.5074, $decoded[0][1], 0.000001);
        $this->assertEqualsWithDelta(-1.2577, $decoded[1][0], 0.000001);
        $this->assertEqualsWithDelta(51.7520, $decoded[1][1], 0.000001);
    }

    public function test_decode_does_not_treat_latitude_as_geojson_x(): void
    {
        $encoded = EncodedPolyline::encode([[-0.1278, 51.5074], [-1.2577, 51.7520]], 6);
        $decoded = EncodedPolyline::decode($encoded, 6);

        $this->assertNotEqualsWithDelta(51.5074, $decoded[0][0], 0.01);
        $this->assertEqualsWithDelta(-0.1278, $decoded[0][0], 0.000001);
        $this->assertEqualsWithDelta(51.5074, $decoded[0][1], 0.000001);
    }

    public function test_precision_six_round_trip_keeps_sub_meter_coordinates(): void
    {
        $points = [
            [13.3888600, 52.5170370],
            [13.3976340, 52.5294070],
        ];

        $decoded = EncodedPolyline::decode(EncodedPolyline::encode($points, 6), 6);

        $this->assertEqualsWithDelta(13.388860, $decoded[0][0], 0.0000006);
        $this->assertEqualsWithDelta(52.517037, $decoded[0][1], 0.0000006);
        $this->assertEqualsWithDelta(13.397634, $decoded[1][0], 0.0000006);
        $this->assertEqualsWithDelta(52.529407, $decoded[1][1], 0.0000006);
    }
}
