<?php

namespace App\Controller;

use App\Service\PhotoService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

class PhotoApiController extends AbstractController
{
    public function __construct(
        private readonly PhotoService $photoService,
    ) {
    }

    #[Route('/get_photos.php', name: 'get_photos', methods: ['GET'])]
    public function list(Request $request): JsonResponse
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('limit', 10));

        try {
            $photos = $this->photoService->listPhotos($page, $limit, withFormattedDate: true);

            return new JsonResponse($photos);
        } catch (\Throwable $e) {
            return new JsonResponse(['error' => $e->getMessage()], 500);
        }
    }
}
