<?php

namespace Tests\Feature;

use Tests\TestCase;

class GpxTest extends TestCase
{
    public function test_import_reads_waypoints_in_longitude_latitude_order(): void
    {
        $gpx = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<gpx version="1.1" creator="test">
  <wpt lat="37.7792" lon="-122.4192"><name>Start</name></wpt>
  <wpt lat="37.5" lon="-122.1"><name>Via</name></wpt>
  <wpt lat="37.3378" lon="-121.8914"><name>End</name></wpt>
</gpx>
XML;

        $this->call('POST', '/api/gpx/import', [], [], [], [
            'CONTENT_TYPE' => 'application/gpx+xml',
        ], $gpx)
            ->assertOk()
            ->assertJson([
                'points' => [
                    ['longitude' => -122.4192, 'latitude' => 37.7792, 'name' => 'Start'],
                    ['longitude' => -122.1, 'latitude' => 37.5, 'name' => 'Via'],
                    ['longitude' => -121.8914, 'latitude' => 37.3378, 'name' => 'End'],
                ],
            ]);
    }

    public function test_import_rejects_empty_body(): void
    {
        $this->call('POST', '/api/gpx/import', [], [], [], [
            'CONTENT_TYPE' => 'application/gpx+xml',
        ], '')
            ->assertStatus(422)
            ->assertJson([
                'message' => 'The GPX file is empty.',
            ]);
    }

    public function test_import_rejects_invalid_xml(): void
    {
        $this->call('POST', '/api/gpx/import', [], [], [], [
            'CONTENT_TYPE' => 'application/gpx+xml',
        ], '<not-gpx')
            ->assertStatus(422)
            ->assertJson([
                'message' => 'The GPX file could not be parsed.',
            ]);
    }

    public function test_export_writes_track_points(): void
    {
        $response = $this->postJson('/api/gpx/export', [
            'name' => 'Eval pair',
            'geometry' => [
                'coordinates' => [
                    [-122.4192, 37.7792],
                    [-121.8914, 37.3378],
                ],
            ],
        ]);

        $response
            ->assertOk()
            ->assertHeader('Content-Type', 'application/gpx+xml; charset=UTF-8');

        $this->assertStringContainsString('lat="37.779200"', $response->getContent());
        $this->assertStringContainsString('lon="-122.419200"', $response->getContent());
        $this->assertStringContainsString('lat="37.337800"', $response->getContent());
    }
}
