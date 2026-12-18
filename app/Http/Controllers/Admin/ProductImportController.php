<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductImportRequest;
use App\Services\ProductImporter;
use App\Support\Toast;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Inertia\Inertia;

class ProductImportController extends Controller
{
    public function __construct(private readonly ProductImporter $importer) {}

    /** Step 1: read the file and send the preview back as flash data. */
    public function preview(ProductImportRequest $request): RedirectResponse
    {
        /** @var UploadedFile $file */
        $file = $request->file('file');

        Inertia::flash('importPreview', $this->importer->preview($file));

        return back();
    }

    /** Step 2: save the new products from the preview. */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate(['token' => ['required', 'string', 'uuid']]);

        $created = $this->importer->commit($validated['token']);

        Toast::success($created === 1 ? 'Imported 1 product.' : "Imported {$created} products.");

        return back();
    }
}
