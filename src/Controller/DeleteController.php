<?php

namespace App\Controller;

use App\Service\PhotoService;
use App\Service\TokenValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DeleteController extends AbstractController
{
    public function __construct(
        private readonly PhotoService $photoService,
        private readonly TokenValidator $tokenValidator,
    ) {
    }

    #[Route('/delete.php', name: 'delete_photos', methods: ['DELETE'])]
    public function delete(Request $request): Response
    {
        if (!$this->tokenValidator->isValidRequest($request)) {
            return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED);
        }

        $this->photoService->deleteAllButNewest(2);

        return new Response('Files deleted successfully');
    }
}
