<?php

namespace App\Http\Controllers;

use App\Gpx\GpxDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GpxController extends Controller
{
    public function import(Request $request): JsonResponse
    {
        $xml = '';

        if ($request->hasFile('file')) {
            $file = $request->file('file');
            $xml = $file?->get() ?? '';
        } else {
            $xml = (string) $request->getContent();
        }

        $points = GpxDocument::import($xml);

        return response()->json([
            'points' => $points,
        ]);
    }

    public function export(Request $request): Response
    {
        $validated = $request->validate([
            'geometry.coordinates' => ['required', 'array', 'min:2'],
            'geometry.coordinates.*' => ['array', 'min:2'],
            'name' => ['sometimes', 'string', 'max:120'],
        ]);

        $coordinates = [];

        foreach ($validated['geometry']['coordinates'] as $coordinate) {
            if (! is_numeric($coordinate[0] ?? null) || ! is_numeric($coordinate[1] ?? null)) {
                continue;
            }

            $coordinates[] = [(float) $coordinate[0], (float) $coordinate[1]];
        }

        $xml = GpxDocument::export(
            $coordinates,
            $validated['name'] ?? 'Bike It List route',
        );

        return response($xml, 200, [
            'Content-Type' => 'application/gpx+xml; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="bike-it-list-route.gpx"',
        ]);
    }
}
