<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Syntadox\Docs\Models\DocArea;
use Syntadox\Docs\Services\DocumentationSearch;

class DocumentationSearchController extends Controller
{
    public function __invoke(
        Request $request,
        string $area,
        string $version,
        string $locale,
        DocumentationSearch $search,
    ) {
        abort_unless(array_key_exists($locale, config('syntadox.locales', [])), 404);

        $areaModel = DocArea::query()
            ->where('slug', $area)
            ->firstOrFail();

        return response()->json([
            'results' => $search->search(
                $request,
                $areaModel,
                $version,
                $locale
            ),
        ]);
    }

    public function all(Request $request, string $locale, DocumentationSearch $search): JsonResponse
    {
        abort_unless(array_key_exists($locale, config('syntadox.locales', [])), 404);

        return response()->json([
            'results' => $search->searchAll($request, $locale),
        ]);
    }
}
