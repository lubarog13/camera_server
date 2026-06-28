<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class AuthController extends AbstractController
{
    public function __construct(
        private readonly string $login,
        private readonly string $password,
        private readonly string $apiToken,
    ) {
    }

    #[Route('/auth.php', name: 'auth', methods: ['GET', 'POST'])]
    #[Route('/auth', name: 'auth_short', methods: ['GET', 'POST'])]
    public function auth(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            if ($request->request->get('login') !== $this->login || $request->request->get('password') !== $this->password) {
                return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED);
            }

            $response = $this->redirectToRoute('gallery');
            $response->headers->setCookie(
                Cookie::create('token', $this->apiToken, time() + 3600, '/')
            );

            return $response;
        }

        return $this->render('auth/login.html.twig');
    }
}
