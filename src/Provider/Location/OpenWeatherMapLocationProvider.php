<?php

namespace App\Provider\Location;

use App\DTO\Location;
use App\Interface\LocationProviderInterface;
use App\Utils\LocationTypeDetector;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;


class OpenWeatherMapLocationProvider implements LocationProviderInterface
{
    public function __construct(
        private HttpClientInterface $client,
        #[Autowire('%open_weather_map_geo_api_url_city%')]
        private string $apiUrl,
        #[Autowire('%open_weather_map_geo_api_url_postcode%')]
        private string $apiUrlWithPostCode,
        #[Autowire('%env(OPEN_WEATHER_MAP_API_KEY)%')]
        private readonly string $apiKey,
        private readonly LocationTypeDetector $locationTypeDetector
    ) {}
    
    public function getLocation(string $locationString): ?Location
    {
        if (empty($locationString)) {
            return null;
        }

        $isPostCode = $this->locationTypeDetector->isPostCode($locationString);
        $urlEndpoint = $isPostCode ? $this->apiUrlWithPostCode : $this->apiUrl;
        $queryParams = $isPostCode ? ['zip' => $locationString . ',FR', 'appid' => $this->apiKey] : ['q' => $locationString, 'appid' => $this->apiKey];

        try {
            $response = $this->client->request('GET', $urlEndpoint, [
                'query' => $queryParams,
                ],
            );

            $locationData = $response->toArray();

            $data = $isPostCode ? $locationData : ($locationData[0] ?? null);

    if ($data === null) {
        return null;
    }

            return new Location(
                latitude: $data['lat'],
                longitude: $data['lon'],
            );

        } catch (ClientExceptionInterface $e) {
            return null;
        }
    }
}
