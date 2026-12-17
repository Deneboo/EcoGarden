<?php

namespace App\Mapper\Weather;

use App\DTO\Weather;
use App\Utils\LocationTypeDetector;

class XWeatherMapping
{
    public function __construct(
        private readonly LocationTypeDetector $locationTypeDetector
    ) {}

    public function map(array $data, string $locationString): Weather
    {
        $response = $data['response'][0];
        $period = $response['periods'][0];
        $isPostCode = $this->locationTypeDetector->isPostCode($locationString);

        return new Weather(
            apiProvider: 'Ces prévisions vous sont proposées par xWeather',
            city: $isPostCode ? ucfirst($response['place']['name']) : ucfirst($locationString),
            temperature: $period['tempC'],
            feelsLike: $period['feelslikeC'],
            humidity: $period['humidity'],
            description: $period['weather'],
            icon: $period['icon'],
            windSpeed: $period['windSpeedKPH'],
            tempMin: null,
            tempMax: null
        );
    }
}