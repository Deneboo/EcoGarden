<?php

namespace App\Controller\Weather;

use App\Entity\User;
use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Services\WeatherService;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class GetWeatherController extends AbstractController
{
    public function __construct(
    private WeatherService $weatherService,
    private readonly LoggerInterface $logger
    ) {}

    #[Route('/api/weather/{city}', name: 'app_weather_city', methods: ['GET'])]
    public function getWeatherByCity(Request $request, string $city): JsonResponse
    {
        return $this->getWeatherResponse($request, 'getWeather', $city);
    }

    #[Route('/api/weather', name: 'app_weather', methods: ['GET'])]
    public function getWeather(Request $request): JsonResponse
    {
        return $this->getWeatherResponse($request, 'getWeather');
    }

    #[Route('/api/weather-full', name: 'app_weather_full', methods: ['GET'])]
    public function getWeatherFull(Request $request): JsonResponse
    {
        return $this->getWeatherResponse($request, 'getWeatherFull');
    }

    /**
     * Retrieves the weather information for the authenticated user based on their postcode and using optional cache control directives.
     *
     * @param Request $request The HTTP request object.
     * @param string $group The serialization group to use for the response.
     *
     * @return JsonResponse The JSON response containing the weather information or an error message.
     */
    private function getWeatherResponse(Request $request, string $group, ?string $city = null): JsonResponse
    {
        try {
            $user = $this->getUser();
            $forceRefresh = $request->headers->getCacheControlDirective('no-cache') === true;

            if (!$user instanceof User) {
                throw $this->createAccessDeniedException();
            }

            $locationString = $city ? trim($city) : $user->getPostCode();

            if (empty($locationString)) {
                return $this->json([
                    'message' => 'Pas de localité renseignée.'
                ], JsonResponse::HTTP_BAD_REQUEST);
            }

            // Start measuring the duration of the weather retrieval process
            $start = microtime(true);

            $weather = $this->weatherService->getWeather($locationString, $forceRefresh);

            // Log the duration of the weather retrieval process,in var/dev.log
            $duration = round((microtime(true) - $start), 2);

            $this->logger->info('RESPONSE DURATION', [
                'location' => $locationString,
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
