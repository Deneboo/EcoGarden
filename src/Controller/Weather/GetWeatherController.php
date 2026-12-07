<?php

namespace App\Controller\Weather;

use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Interface\WeatherProviderInterface;
use App\Services\GeocodingLocationService;
use App\Services\WeatherService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class GetWeatherController extends AbstractController
{
    public function __construct(
    private WeatherService $weatherService,
    private WeatherProviderInterface $weatherProvider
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
            $postCode = $user->getPostCode();

            if (empty($postCode)) {
                return $this->json([
                    'message' => 'Aucun code postal renseigné.'
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            $weather = $this->weatherService->getWeather($postCode);

            return $this->json(
                $weather,
                JsonResponse::HTTP_OK,
                [],
                ['groups' => [$group]]
            );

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
