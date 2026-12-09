<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Les erreurs HTTP "techniques" (404 route inconnue, 405 mauvaise méthode...)
 * sont renvoyées en JSON, comme le reste de l'API.
 */
final class JsonHttpExceptionListener
{
    #[AsEventListener(event: KernelEvents::EXCEPTION)]
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        if (!$exception instanceof HttpExceptionInterface) {
            return;
        }

        $status = $exception->getStatusCode();

        $message = match ($status) {
            Response::HTTP_NOT_FOUND => 'Ressource introuvable.',
            Response::HTTP_METHOD_NOT_ALLOWED => 'Méthode HTTP non autorisée pour cette route.',
            default => Response::$statusTexts[$status] ?? 'Erreur.',
        };

        $event->setResponse(new JsonResponse(['error' => $message], $status, $exception->getHeaders()));
    }
}
