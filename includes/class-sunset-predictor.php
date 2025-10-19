<?php
/**
 * Sunset Beauty Predictor Class
 * Configurable for any location with home/horizon setup
 */

class Scootercam_Sunset_Predictor {
    private $config;
    private $cacheFile;
    private $cacheExpiry = 1800; // 30 minutes
    
    public function __construct($config) {
        $this->config = $config;
        
        // Set cache file in WordPress uploads directory
        $upload_dir = wp_upload_dir();
        $this->cacheFile = $upload_dir['basedir'] . '/sunset_cache.json';
    }
    
    /**
     * Get cached data or fetch fresh data
     */
    private function getCachedData($key, $fetchFunction) {
        $cacheData = [];
        
        // Load existing cache
        if (file_exists($this->cacheFile)) {
            $cacheContent = file_get_contents($this->cacheFile);
            $cacheData = json_decode($cacheContent, true) ?: [];
        }
        
        // Check if cached data exists and is still valid
        if (isset($cacheData[$key]) && 
            isset($cacheData[$key]['timestamp']) && 
            (time() - $cacheData[$key]['timestamp']) < $this->cacheExpiry) {
            return $cacheData[$key]['data'];
        }
        
        // Fetch fresh data
        try {
            $freshData = $fetchFunction();
            
            // Store in cache
            $cacheData[$key] = [
                'timestamp' => time(),
                'data' => $freshData
            ];
            
            file_put_contents($this->cacheFile, json_encode($cacheData));
            return $freshData;
            
        } catch (Exception $e) {
            // If fetch fails and we have old cached data, use it
            if (isset($cacheData[$key]['data'])) {
                return $cacheData[$key]['data'];
            }
            throw $e;
        }
    }
    
    /**
     * Calculate sunset beauty score
     */
    public function calculateSunsetScore($homeWeather, $horizonWeather = null) {
        $score = 0;
        $factors = [];
        $weights = $this->config['weights'];
        
        // Cloud coverage
        $clouds = isset($homeWeather['clouds']['all']) ? $homeWeather['clouds']['all'] : 0;
        $cloudPoints = 0;
        if ($clouds >= 25 && $clouds <= 55) {
            $cloudPoints = $weights['clouds'];
            $factors[] = "Optimal clouds ({$clouds}%)";
        } elseif ($clouds >= 15 && $clouds <= 70) {
            $cloudPoints = $weights['clouds'] * 0.625;
            $factors[] = "Good clouds ({$clouds}%)";
        } elseif ($clouds < 15) {
            $cloudPoints = $weights['clouds'] * 0.375;
            $factors[] = "Clear sky ({$clouds}%)";
        } else {
            $cloudPoints = $weights['clouds'] * 0.125;
            $factors[] = "Heavy clouds ({$clouds}%)";
        }
        $score += $cloudPoints;
        
        // Visibility
        $visibility = isset($homeWeather['visibility']) ? $homeWeather['visibility'] / 1000 : 10;
        $visPoints = 0;
        if ($visibility >= 10) {
            $visPoints = $weights['visibility'];
            $factors[] = "Excellent visibility (" . round($visibility, 1) . "km)";
        } elseif ($visibility >= 6) {
            $visPoints = $weights['visibility'] * 0.8;
            $factors[] = "Good visibility (" . round($visibility, 1) . "km)";
        } elseif ($visibility >= 3) {
            $visPoints = $weights['visibility'] * 0.4;
            $factors[] = "Moderate visibility (" . round($visibility, 1) . "km)";
        } else {
            $visPoints = $weights['visibility'] * 0.08;
            $factors[] = "Poor visibility (" . round($visibility, 1) . "km)";
        }
        $score += $visPoints;
        
        // Humidity
        $humidity = isset($homeWeather['main']['humidity']) ? $homeWeather['main']['humidity'] : 50;
        $humidityPoints = 0;
        if ($humidity >= 45 && $humidity <= 75) {
            $humidityPoints = $weights['humidity'];
            $factors[] = "Ideal humidity ({$humidity}%)";
        } elseif ($humidity >= 35 && $humidity <= 85) {
            $humidityPoints = $weights['humidity'] * 0.6;
            $factors[] = "Good humidity ({$humidity}%)";
        } else {
            $humidityPoints = $weights['humidity'] * 0.25;
            $factors[] = "Suboptimal humidity ({$humidity}%)";
        }
        $score += $humidityPoints;
        
        // Wind
        $windSpeed = isset($homeWeather['wind']['speed']) ? $homeWeather['wind']['speed'] : 0;
        $windSpeedMph = $windSpeed * 2.237;
        $windPoints = 0;
        if ($windSpeedMph >= 5 && $windSpeedMph <= 15) {
            $windPoints = $weights['wind'];
            $factors[] = "Perfect breeze (" . round($windSpeedMph, 1) . " mph)";
        } elseif ($windSpeedMph >= 2 && $windSpeedMph <= 20) {
            $windPoints = $weights['wind'] * 0.667;
            $factors[] = "Light winds (" . round($windSpeedMph, 1) . " mph)";
        } elseif ($windSpeedMph < 2) {
            $windPoints = $weights['wind'] * 0.333;
            $factors[] = "Very calm (" . round($windSpeedMph, 1) . " mph)";
        } else {
            $windPoints = $weights['wind'] * 0.133;
            $factors[] = "Strong winds (" . round($windSpeedMph, 1) . " mph)";
        }
        $score += $windPoints;
        
        // Weather conditions
        $condition = isset($homeWeather['weather'][0]['main']) ? $homeWeather['weather'][0]['main'] : 'Unknown';
        $weatherPoints = 0;
        if ($condition === 'Clouds') {
            $weatherPoints = $weights['weather'];
            $factors[] = 'Partly cloudy conditions';
        } elseif ($condition === 'Clear') {
            $weatherPoints = $weights['weather'] * 0.8;
            $factors[] = 'Clear conditions';
        } elseif ($condition === 'Mist' || $condition === 'Haze') {
            $weatherPoints = $weights['weather'] * 0.533;
            $factors[] = 'Atmospheric haze';
        } elseif ($condition === 'Rain' || $condition === 'Drizzle') {
            $weatherPoints = 0;
            $factors[] = 'Precipitation present';
        } else {
            $weatherPoints = $weights['weather'] * 0.333;
            $factors[] = $condition . ' conditions';
        }
        $score += $weatherPoints;
        
        // Temperature bonus
        $temp = isset($homeWeather['main']['temp']) ? $homeWeather['main']['temp'] : 15;
        $tempF = ($temp * 9/5) + 32;
        if ($tempF >= 60 && $tempF <= 80) {
            $score += $weights['temp'];
            $factors[] = "Comfortable temp (" . round($tempF) . "°F)";
        }
        
        // Horizon contrast analysis
        if ($horizonWeather && $this->config['horizon']['enabled']) {
            $horizonScore = $this->calculateHorizonContrast($homeWeather, $horizonWeather);
            $score += $horizonScore['points'];
            if (!empty($horizonScore['factor'])) {
                $factors[] = $horizonScore['factor'];
            }
        }
        
        $finalScore = max(0, min($score, 100));
        
        return [
            'score' => round($finalScore),
            'grade' => $this->getGrade($finalScore),
            'factors' => $factors
        ];
    }
    
    /**
     * Calculate horizon contrast bonus
     * Best sunsets: clear here + clouds on horizon
     */
    private function calculateHorizonContrast($homeWeather, $horizonWeather) {
        $homeClouds = isset($homeWeather['clouds']['all']) ? $homeWeather['clouds']['all'] : 0;
        $horizonClouds = isset($horizonWeather['clouds']['all']) ? $horizonWeather['clouds']['all'] : 0;
        
        $homeCondition = isset($homeWeather['weather'][0]['main']) ? $homeWeather['weather'][0]['main'] : 'Unknown';
        $horizonCondition = isset($horizonWeather['weather'][0]['main']) ? $horizonWeather['weather'][0]['main'] : 'Unknown';
        
        $maxPoints = $this->config['weights']['horizon'];
        $points = 0;
        $factor = '';
        
        // Best scenario: Clear/light clouds here, moderate clouds on horizon
        if ($homeClouds < 30 && $horizonClouds >= 25 && $horizonClouds <= 70) {
            $points = $maxPoints;
            $factor = "Perfect contrast: clear viewing with horizon clouds ({$horizonClouds}% at " . 
                     $this->config['horizon']['name'] . ")";
        }
        // Good scenario: Some clouds here, different pattern on horizon
        elseif (abs($homeClouds - $horizonClouds) >= 20) {
            $points = $maxPoints * 0.6;
            $factor = "Good contrast with " . $this->config['horizon']['name'] . " ({$horizonClouds}% clouds)";
        }
        // Neutral: Similar conditions
        elseif (abs($homeClouds - $horizonClouds) < 15) {
            $points = $maxPoints * 0.3;
            $factor = "Similar conditions at horizon";
        }
        // Poor: Rain/storms on horizon
        elseif ($horizonCondition === 'Rain' || $horizonCondition === 'Thunderstorm') {
            $points = 0;
            $factor = "Storms on horizon reduce visibility";
        }
        // Moderate
        else {
            $points = $maxPoints * 0.4;
            $factor = "Moderate contrast with horizon";
        }
        
        return [
            'points' => $points,
            'factor' => $factor
        ];
    }
    
    /**
     * Convert score to letter grade
     */
    private function getGrade($score) {
        if ($score >= 93) return 'A+';
        if ($score >= 89) return 'A';
        if ($score >= 85) return 'A-';
        if ($score >= 81) return 'B+';
        if ($score >= 77) return 'B';
        if ($score >= 73) return 'B-';
        if ($score >= 69) return 'C+';
        if ($score >= 65) return 'C';
        if ($score >= 61) return 'C-';
        if ($score >= 57) return 'D+';
        if ($score >= 53) return 'D';
        if ($score >= 50) return 'D-';
        return 'F';
    }
    
    /**
     * Get current weather data (with caching)
     */
    public function getCurrentWeather($location = 'home') {
        $loc = $this->config[$location];
        $cacheKey = "current_weather_{$location}";
        
        return $this->getCachedData($cacheKey, function() use ($loc) {
            $url = "https://api.openweathermap.org/data/2.5/weather?lat={$loc['lat']}&lon={$loc['lon']}&appid={$this->config['api_key']}&units=metric";
            
            $response = wp_remote_get($url);
            
            if (is_wp_error($response)) {
                throw new Exception('Failed to fetch current weather data');
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from weather API');
            }
            
            return $data;
        });
    }
    
    /**
     * Get forecast data (with caching)
     */
    public function getEveningForecast() {
        $loc = $this->config['home'];
        
        return $this->getCachedData('evening_forecast', function() use ($loc) {
            $url = "https://api.openweathermap.org/data/2.5/forecast?lat={$loc['lat']}&lon={$loc['lon']}&appid={$this->config['api_key']}&units=metric";
            
            $response = wp_remote_get($url);
            
            if (is_wp_error($response)) {
                throw new Exception('Failed to fetch forecast data');
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from forecast API');
            }
            
            // Filter for evening hours (5-8 PM in home timezone)
            $eveningForecasts = [];
            $timezone = new DateTimeZone($loc['timezone']);
            
            foreach ($data['list'] as $item) {
                $dt = new DateTime('@' . $item['dt']);
                $dt->setTimezone($timezone);
                $hour = (int)$dt->format('H');
                
                if ($hour >= 17 && $hour <= 20) {
                    // Get horizon weather for the same time
                    if ($this->config['horizon']['enabled']) {
                        try {
                            $horizonWeather = $this->getHorizonWeatherAtTime($item['dt']);
                            $item['horizon_weather'] = $horizonWeather;
                        } catch (Exception $e) {
                            // Continue without horizon data if it fails
                            $item['horizon_weather'] = null;
                        }
                    }
                    $eveningForecasts[] = $item;
                }
            }
            
            return array_slice($eveningForecasts, 0, 3);
        });
    }
    
    /**
     * Get horizon weather at specific time
     */
    private function getHorizonWeatherAtTime($timestamp) {
        $loc = $this->config['horizon'];
        $cacheKey = "horizon_forecast";
        
        $forecast = $this->getCachedData($cacheKey, function() use ($loc) {
            $url = "https://api.openweathermap.org/data/2.5/forecast?lat={$loc['lat']}&lon={$loc['lon']}&appid={$this->config['api_key']}&units=metric";
            
            $response = wp_remote_get($url);
            
            if (is_wp_error($response)) {
                throw new Exception('Failed to fetch horizon forecast data');
            }
            
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                throw new Exception('Invalid JSON response from horizon API');
            }
            
            return $data['list'];
        });
        
        // Find closest forecast to the timestamp
        $closest = null;
        $smallestDiff = PHP_INT_MAX;
        
        foreach ($forecast as $item) {
            $diff = abs($item['dt'] - $timestamp);
            if ($diff < $smallestDiff) {
                $smallestDiff = $diff;
                $closest = $item;
            }
        }
        
        return $closest;
    }
    
    /**
     * Get sunset time for today (with caching)
     */
    public function getSunsetTime() {
        return $this->getCachedData('sunset_time', function() {
            $loc = $this->config['home'];
            $url = "https://api.sunrise-sunset.org/json?lat={$loc['lat']}&lng={$loc['lon']}&formatted=0";
            
            $response = wp_remote_get($url);
            
            if (!is_wp_error($response)) {
                $body = wp_remote_retrieve_body($response);
                $data = json_decode($body, true);
                if (isset($data['results']['sunset'])) {
                    return $data['results']['sunset'];
                }
            }
            
            return null;
        });
    }
    
    /**
     * Get just the sunset time for display
     */
    public function getSunsetTimeOnly() {
        try {
            $sunsetTime = $this->getSunsetTime();
            if ($sunsetTime) {
                $dt = new DateTime($sunsetTime);
                $dt->setTimezone(new DateTimeZone($this->config['home']['timezone']));
                return $dt->format('g:i A');
            }
            return "Unknown";
        } catch (Exception $e) {
            return "Unknown";
        }
    }
    
    /**
     * Format sunset time for display
     */
    public function formatSunsetTime($isoString) {
        if (!$isoString) return 'Unknown';
        
        $dt = new DateTime($isoString);
        $dt->setTimezone(new DateTimeZone($this->config['home']['timezone']));
        return $dt->format('g:i A');
    }
    
    /**
     * Format forecast date/time
     */
    public function formatDateTime($timestamp) {
        $dt = new DateTime('@' . $timestamp);
        $dt->setTimezone(new DateTimeZone($this->config['home']['timezone']));
        return $dt->format('D, M j g:i A');
    }
    
    /**
     * Clear cache
     */
    public function clearCache() {
        if (file_exists($this->cacheFile)) {
            unlink($this->cacheFile);
        }
    }
}