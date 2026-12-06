<?php

namespace Syntadox\Docs\Http\Controllers;

use Illuminate\Routing\Controller;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Syntadox\Docs\Services\DocumentationImages;

class DocumentationImageController extends Controller
{
    public function show(string $path, DocumentationImages $images): StreamedResponse
    {
        return $images->response($path);
    }
}
