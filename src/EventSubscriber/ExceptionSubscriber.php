<?php

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

class ExceptionSubscriber implements EventSubscriberInterface
{
    public function onExceptionEvent(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if ($exception instanceof HttpExceptionInterface) {

            $status = $exception->getStatusCode();

            $message = match ($status) {
                400 => 'Requête invalide.',
                401 => 'Authentification requise.',
                403 => 'Accès interdit, vous n\'avez pas les droits pour accéder à cette ressource.',
                404 => 'Ressource non trouvée.',
                405 => 'Méthode HTTP non autorisée.',
                409 => 'Conflit avec une ressource existante.',
                422 => 'Les données envoyées sont invalides.',
                500 => 'Une erreur interne est survenue.',
                default => 'Une erreur est survenue.'
            };

            $data = [
                'status' => $status,
                'message' => $message
            ];

            $event->setResponse(new JsonResponse($data));

        } else {
            $status = 500;

            $event->setResponse(new JsonResponse([
                'status' => $status,
                'message' => 'Une erreur interne est survenue.',
            ], $status));
        }
    }

    public static function getSubscribedEvents(): array
    {
        return [
            ExceptionEvent::class => 'onExceptionEvent',
        ];
    }
}
