<?php

namespace App\Mapper\Weather;

use App\DTO\Weather;
use App\Utils\LocationTypeDetector;

class OpenWeatherMapMapping
{
        
    public function __construct(
        private readonly LocationTypeDetector $locationTypeDetector
    ) {}
    public function map(array $data, string $locationString): Weather
    {
        $isPostCode = $this->locationTypeDetector->isPostCode($locationString);

        return new Weather(
            apiProvider: 'Ces prévisions vous sont proposées par OpenWeatherMap',
            city: $isPostCode ? ucfirst($data['name']) : ucfirst($locationString),
            temperature: $data['main']['temp'],
            feelsLike: $data['main']['feels_like'],
            humidity: $data['main']['humidity'],
            description: $data['weather'][0]['description'],
            icon: $data['weather'][0]['icon'],
            windSpeed: $data['wind']['speed'],
            tempMin: $data['main']['temp_min'],
            tempMax: $data['main']['temp_max']
        );
    }
}