<?php

namespace App\Services;

use App\DTO\Location;
use App\DTO\Weather;
use App\Exception\LocationNotFoundException;
use App\Exception\WeatherProviderException;
use App\Interface\LocationProviderInterface;
use App\Interface\WeatherProviderInterface;

// Peut etre supprimé, on peut directement appeler l'interface !!!
class WeatherService
{
    public function __construct(
        private readonly LocationProviderInterface $locationProvider,
        private readonly WeatherProviderInterface $weatherProvider,
    ) {}

    public function getWeather(string $postCode): Weather
    {
        try {
            $geoLocation = $this->locationProvider->getLocation($postCode);
            if ($geoLocation === null) {
                throw new LocationNotFoundException(
                    'Localisation introuvable pour ce code postal.'
                );
            }
            $location = new Location(
                latitude: $geoLocation->getLatitude(),
                longitude: $geoLocation->getLongitude()
            );
            return $this->weatherProvider->getWeather($location);
        } catch (LocationNotFoundException $e) {
            throw $e;
        } catch (\Throwable $e) {
            throw new WeatherProviderException(
                'Impossible de récupérer les données météo.',
                previous: $e
            );
        }
    }
}