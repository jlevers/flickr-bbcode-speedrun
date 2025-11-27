<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use App\Services\FlickrService;
use Illuminate\Http\Request;

class FlickrController extends Controller
{
    public function __construct(private FlickrService $flickr)
    {
    }

    public function index(Request $request): View
    {
        $sizes = [
            ['value' => 'thumbnail', 'label' => 'Thumbnail (150px)'],
            ['value' => 'small', 'label' => 'Small (240px)'],
            ['value' => 'medium', 'label' => 'Medium (640px)'],
            ['value' => 'large', 'label' => 'Large (1024px)'],
        ];

        return view('flickr.index', [
            'sizes' => $sizes,
        ]);
    }

    public function photosets(): JsonResponse
    {
        return response()->json([
            'photosets' => $this->flickr->listPhotosets(),
        ]);
    }

    public function photos(Request $request, string $photosetId): JsonResponse
    {
        $page = max(1, (int) $request->query('page', 1));
        $perPage = (int) $request->query('per_page', 100);

        return response()->json(
            $this->flickr->photosInSet($photosetId, $page, $perPage)
        );
    }
}
