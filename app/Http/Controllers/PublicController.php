<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PublicSnapshot;
use Illuminate\Http\Response;

class PublicController extends Controller
{
    public function __construct(private readonly PublicSnapshot $snapshot) {}

    public function show(): Response
    {
        $data = $this->snapshot->data();

        return response()
            ->view('public.index', [...$data, 'etag' => $this->snapshot->etag($data)])
            ->header('Cache-Control', 'no-cache');
    }
}
