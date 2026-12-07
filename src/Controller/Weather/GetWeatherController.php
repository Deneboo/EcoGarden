<?php

namespace App\Controller\Weather;

use App\Entity\User;
use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Services\WeatherService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\Cache\TagAwareCacheInterface;

final class GetWeatherController extends AbstractController
{
    public function __construct(
    private WeatherService $weatherService,
    private readonly TagAwareCacheInterface $cachePool,
    private readonly LoggerInterface $logger
    ) {}

    #[Route('/api/weather', name: 'app_weather', methods: ['GET'])]
    public function getWeather(): JsonResponse
    {
        return $this->getWeatherResponse('getWeather');
    }

    #[Route('/api/weather/full', name: 'app_weather_full', methods: ['GET'])]
    public function getWeatherFull(): JsonResponse
    {
        return $this->getWeatherResponse('getWeatherFull');
    }

    private function getWeatherResponse(string $group): JsonResponse
    {
        try {
            $user = $this->getUser();

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }
            $postCode = $user->getPostCode();

            if (empty($postCode)) {
                return $this->json([
                    'message' => 'Aucun code postal renseigné.'
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            // Start measuring the duration of the weather retrieval process
            $start = microtime(true);

            $weather = $this->cachePool->get('weather_' . $postCode, function (ItemInterface $item) use ($postCode) {
                $item->expiresAfter(900); // 15 minutes
                return $this->weatherService->getWeather($postCode);
            });

            // Log the duration of the weather retrieval process,in var/dev.log
            $duration = round((microtime(true) - $start), 2);
            $this->logger->info('RESPONSE DURATION', [
                'postcode' => $postCode,
                'duration' => $duration . ' seconds',
            ]);

            return $this->json($weather, JsonResponse::HTTP_OK, [], ['groups' => [$group]]);

        } catch (LocationNotFoundException $e) {
            return $this->json(
                ['message' => $e->getMessage()],
                JsonResponse::HTTP_NOT_FOUND
            );

        } catch (WeatherProviderException $e) {
            return $this->json(
                ['message' => $e->getMessage()],
                JsonResponse::HTTP_BAD_GATEWAY
            );
        }
    }
}
