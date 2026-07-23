<?php

namespace App\Controller;

use App\Service\LedStateService;
use App\Service\TokenValidator;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class LedStateController extends AbstractController
{
    public function __construct(
        private readonly LedStateService $ledStateService,
        private readonly TokenValidator $tokenValidator,
    ) {
    }

    #[Route('/getledstate.php', name: 'led_state', methods: ['GET', 'POST'])]
    public function handle(Request $request): Response
    {
        if (!$this->tokenValidator->isValidRequest($request)) {
            return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED);
        }

        if ($request->isMethod('GET')) {
            return new JsonResponse(['led_state' => $this->ledStateService->getState(), 'servo_state' => $this->ledStateService->getServoState()]);
        }

        if (!$request->request->has('led_state')) {
            return new Response('Bad Request', Response::HTTP_BAD_REQUEST);
        }

        $priority = (string) $request->request->get('priority', 'normal');
        $state = $this->ledStateService->setState((string) $request->request->get('led_state'), $priority);
        $response = ['led_state' => $state];
        if ($request->request->has('servo_state')) {
            $this->ledStateService->setServoState((string) $request->request->get('servo_state'));
            $response['servo_state'] = $this->ledStateService->getServoState();
        }
        if ($request->request->has('temperature')) {
            $this->ledStateService->setTemperature((float) $request->request->get('temperature'));
            $response['temperature'] = $this->ledStateService->getTemperature();
        }
        return new JsonResponse($response);
    }
}
