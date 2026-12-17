<?php

namespace App\Provider\Location;

use App\DTO\Location;
use App\Interface\LocationProviderInterface;
use App\Utils\LocationTypeDetector;
use App\Utils\StringNormalizer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class GeoApiGouvProvider implements LocationProviderInterface
{
    public function __construct(
        private HttpClientInterface $client,
        #[Autowire('%geo_api_gouv_url%')]
        private string $apiUrl,
        private readonly LocationTypeDetector $locationTypeDetector,
        private readonly StringNormalizer $stringNormalizer
    ) {}
    
    public function getLocation(string $locationString): ?Location
    {
        if (empty($locationString)) {
            return null;
        }

        $isPostCode = $this->locationTypeDetector->isPostCode($locationString);
        if($isPostCode ==false) {
            $locationString = $this->stringNormalizer->normalize($locationString);
        }
        // dd($locationString);
        $queryParams = $isPostCode
            ? ['codePostal' => $locationString, 'fields' => 'nom,centre']
            : ['nom' => $locationString, 'fields' => 'nom,centre'];

        try {
            $response = $this->client->request('GET', $this->apiUrl, [
                'query' => $queryParams,
                ],
            );

            $data = $response->toArray();
            // dd($data);

             $locationData = null;

             if ($isPostCode) {
                $locationData = $data[0] ?? null;
            } else {
                $searchName = $this->stringNormalizer->normalize($locationString);

                foreach ($data as $commune) {
                    $communeName = $this->stringNormalizer->normalize($commune['nom']);

                    if (
                        $communeName === $searchName
                        || str_starts_with($communeName, $searchName . '-')
                    ) {
                        $locationData = $commune;
                        break;
                    }
                }
        }

            if ($locationData === null) {
                return null;
            }

            $coordinates = $locationData['centre']['coordinates'];

            $longitude = $coordinates[0];
            $latitude = $coordinates[1];

            return new Location(
                latitude: $latitude,
                longitude: $longitude,
            );

        } catch (ClientExceptionInterface $e) {
            return null;
        }
    }
}