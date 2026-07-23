<?php

namespace App\Controller;

use App\Service\LedStateService;
use App\Service\PhotoService;
use App\Service\TokenValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class GalleryController extends AbstractController
{
    public function __construct(
        private readonly PhotoService $photoService,
        private readonly LedStateService $ledStateService,
        private readonly TokenValidator $tokenValidator,
        private readonly string $apiToken,
    ) {
    }

    #[Route('/', name: 'gallery', methods: ['GET'])]
    #[Route('/index.php', name: 'gallery_legacy', methods: ['GET'])]
    public function index(Request $request): Response
    {
        if (!$this->tokenValidator->isValidCookie($request->cookies->get('token'))) {
            return $this->redirectToRoute('auth');
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $limit = max(1, (int) $request->query->get('limit', 10));
        $photos = $this->photoService->listPhotos($page, $limit);
        $totalPhotos = $this->photoService->countPhotos();
        $pageCount = (int) ceil($totalPhotos / $limit);

        return $this->render('gallery/index.html.twig', [
            'photos' => $photos,
            'page' => $page,
            'limit' => $limit,
            'pageCount' => $pageCount,
            'totalPhotos' => $totalPhotos,
            'ledOn' => $this->ledStateService->isOn(),
            'servoState' => $this->ledStateService->getServoState(),
            'token' => $this->apiToken,
            'temperature' => $this->ledStateService->getTemperature(),
        ]);
    }
}
