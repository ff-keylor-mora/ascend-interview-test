<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PublicSnapshot;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Polled by resources/js/public.ts. Answers 304 when nothing changed, so
 * the many open phones cost almost nothing.
 */
class PublicSnapshotController extends Controller
{
    public function __construct(private readonly PublicSnapshot $snapshot) {}

    public function __invoke(Request $request): Response|JsonResponse
    {
        $data = $this->snapshot->data();
        $etag = $this->snapshot->etag($data);
        $headers = ['ETag' => "\"{$etag}\"", 'Cache-Control' => 'no-cache'];

        if (in_array("\"{$etag}\"", $request->getETags(), true)) {
            return response()->noContent(304, $headers);
        }

        return response()->json([
            'etag' => $etag,
            'sections' => $this->snapshot->sections($data),
        ], 200, $headers);
    }
}
