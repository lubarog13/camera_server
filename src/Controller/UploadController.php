<?php

namespace App\Controller;

use App\Service\PhotoService;
use App\Service\TokenValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class UploadController extends AbstractController
{
    public function __construct(
        private readonly PhotoService $photoService,
        private readonly TokenValidator $tokenValidator,
    ) {
    }

    #[Route('/upload.php', name: 'upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        if (!$this->tokenValidator->isValidRequest($request)) {
            return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED);
        }

        $file = $this->resolveUploadedFile($request);
        if (!$file instanceof UploadedFile) {
            return new Response('File is not an image.', Response::HTTP_BAD_REQUEST);
        }

        try {
            $this->photoService->upload($file);
        } catch (\InvalidArgumentException $e) {
            return new Response($e->getMessage(), Response::HTTP_BAD_REQUEST);
        }

        return new Response(null, Response::HTTP_OK);
    }

    private function resolveUploadedFile(Request $request): ?UploadedFile
    {
        $file = $request->files->get('file');
        if ($file instanceof UploadedFile) {
            return $file;
        }
        if (is_array($file) && isset($file[0]) && $file[0] instanceof UploadedFile) {
            return $file[0];
        }

        return null;
    }
}
