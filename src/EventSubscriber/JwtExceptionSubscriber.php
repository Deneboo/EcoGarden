<?php

namespace App\EventSubscriber;

use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTExpiredEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTInvalidEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Event\JWTNotFoundEvent;
use Lexik\Bundle\JWTAuthenticationBundle\Events;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class JwtExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            Events::JWT_EXPIRED => 'onJwtExpired',
            Events::JWT_INVALID => 'onJwtInvalid',
            Events::JWT_NOT_FOUND => 'onJwtNotFound',
        ];
    }

    private function getErrorMessage(string $event): string
    {
        return 'Authentification requise, jeton d\'authentification' . match ($event) {
            Events::JWT_EXPIRED => ' expiré.',
            Events::JWT_INVALID => ' invalide.',
            Events::JWT_NOT_FOUND => ' manquant.',
        };
    }

    public function onJwtExpired(JWTExpiredEvent $event): void
    {
        $event->setResponse(
            $this->createUnauthorizedResponse($this->getErrorMessage(Events::JWT_EXPIRED), 'TOKEN_EXPIRED')
        );
    }

    public function onJwtInvalid(JWTInvalidEvent $event): void
    {
        $event->setResponse(
            $this->createUnauthorizedResponse($this->getErrorMessage(Events::JWT_INVALID), 'TOKEN_INVALID')
        );
    }

    public function onJwtNotFound(JWTNotFoundEvent $event): void
    {
        $event->setResponse(
            $this->createUnauthorizedResponse($this->getErrorMessage(Events::JWT_NOT_FOUND), 'TOKEN_NOT_FOUND')
        );
    }

    private function createUnauthorizedResponse(string $message, string $code): JsonResponse
    {
        return new JsonResponse([
            'status' => Response::HTTP_UNAUTHORIZED,
            'code' => $code,
            'message' => $message,
        ], Response::HTTP_UNAUTHORIZED);
    }
}