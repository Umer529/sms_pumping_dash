<?php

namespace App\Http\Controllers\Api;

use App\Models\Connection;
use App\Models\NumberRange;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receive SMS from HTTP webhook. Alias map resolves range, 202 if no range.
 */
class HttpReceiveController
{
    public function store(Request $request): Response
    {
        $connection = $request->attributes->get('connection');
        $alias = $request->input('range') ?? $request->input('provider');

        if (!$alias) {
            return response('', 202);
        }

        $resolved = $connection->resolveAlias($alias);

        if (!$resolved) {
            return response('', 202);
        }

        $range = NumberRange::find($resolved['range_id'] ?? null);

        if (!$range) {
            return response('', 202);
        }

        // TODO: Queue ingest job in phase 11
        // IngestSms::dispatch($request->all(), $range);

        return response('OK', 200);
    }
}
