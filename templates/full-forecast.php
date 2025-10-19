<?php
/**
 * Full Sunset Forecast Template
 * Variables available: $predictor, $forecast, $weather, $prediction, $sunsetTime
 */

// Build forecast predictions array
$forecastPredictions = [];
foreach ($forecast as $item) {
    $horizonWeather = isset($item['horizon_weather']) ? $item['horizon_weather'] : null;
    $forecastPredictions[] = [
        'data' => $item,
        'prediction' => $predictor->calculateSunsetScore($item, $horizonWeather)
    ];
}

$homeName = get_option('scootercam_sunset_home_name', 'Your Location');
$horizonName = get_option('scootercam_sunset_horizon_name', 'Horizon');
$horizonEnabled = get_option('scootercam_sunset_enable_horizon', '1') === '1';
?>

<div class="sunset-forecast-container">
    
    <!-- Header -->
    <div class="sunset-center sunset-mb-20">
        <p class="sunset-subtitle"><?php echo esc_html($homeName); ?></p>
        <h1 class="sunset-main-title">Sunset Forecast</h1>
        <p class="sunset-subtitle">it's <em>science!</em></p>
    </div>

    <!-- Current Conditions -->
    <div class="sunset-card">
        <h2 class="sunset-header"><i class="fa fa-sun-o"></i> Tonight's Sunset Forecast</h2>
        
        <div class="sunset-row">
            <div class="sunset-col-4">
                <div class="sunset-center" style="margin: 20px 0;">
                    <div class="sunset-score-display"><?php echo esc_html($prediction['score']); ?>/100</div>
                    <div class="sunset-grade-display">Grade: <?php echo esc_html($prediction['grade']); ?></div>
                    <div class="sunset-detail" style="margin-top: 10px;">
                        Sunset: <strong><?php echo esc_html($predictor->formatSunsetTime($sunsetTime)); ?></strong>
                    </div>
                </div>
                
                <!-- Weather Stats -->
                <div class="sunset-row">
                    <div class="sunset-col-6">
                        <div class="weather-stat">
                            <i class="fa fa-cloud"></i> <?php echo esc_html($weather['clouds']['all'] ?? 0); ?>% clouds
                        </div>
                    </div>
                    <div class="sunset-col-6">
                        <div class="weather-stat">
                            <i class="fa fa-eye"></i> <?php echo esc_html(round(($weather['visibility'] ?? 10000) / 1000, 1)); ?>km vis
                        </div>
                    </div>
                    <div class="sunset-col-6">
                        <div class="weather-stat">
                            <i class="fa fa-tint"></i> <?php echo esc_html($weather['main']['humidity'] ?? 0); ?>% humidity
                        </div>
                    </div>
                    <div class="sunset-col-6">
                        <div class="weather-stat">
                            <i class="fa fa-flag"></i> <?php echo esc_html(round(($weather['wind']['speed'] ?? 0) * 2.237, 1)); ?> mph
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="sunset-col-8">
                <h4 class="sunset-header" style="font-size: 1.1rem;">Contributing Factors:</h4>
                <ul class="factor-list">
                    <?php foreach ($prediction['factors'] as $factor): ?>
                        <li><?php echo esc_html($factor); ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
    
    <!-- Forecast -->
    <div class="sunset-card">
        <h2 class="sunset-header"><i class="fa fa-calendar"></i> 3-Day Evening Forecast</h2>
        
        <?php foreach ($forecastPredictions as $item): ?>
            <div class="forecast-item">
                <div class="sunset-row">
                    <div class="sunset-col-9">
                        <div class="forecast-date">
                            <?php echo esc_html($predictor->formatDateTime($item['data']['dt'])); ?>
                        </div>
                        <div class="forecast-conditions">
                            <?php echo esc_html($item['data']['weather'][0]['description'] ?? 'Unknown conditions'); ?>
                        </div>
                        <div class="forecast-details">
                            <?php echo esc_html($item['data']['clouds']['all'] ?? 0); ?>% clouds • 
                            <?php echo esc_html(round(($item['data']['visibility'] ?? 10000) / 1000, 1)); ?>km vis
                        </div>
                    </div>
                    <div class="sunset-col-3">
                        <div class="forecast-score">
                            <div class="forecast-score-number">
                                <?php echo esc_html($item['prediction']['score']); ?>
                            </div>
                            <div class="forecast-score-grade">
                                <?php echo esc_html($item['prediction']['grade']); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Understanding Guide -->
    <div class="sunset-card">
        <h2 class="sunset-header"><i class="fa fa-question-circle"></i> Understanding the Sunset Forecast</h2>
        
        <div class="sunset-grid-thirds">
            <div>
                <h3 style="color: #1a365d; font-weight: 700; font-size: 1.2rem;">What Makes Great Sunsets?</h3>
                <ul class="factor-list">
                    <li><strong>Unobstructed horizon:</strong> Clear view to the west</li>
                    <li><strong>Water reflection:</strong> Doubles the visual impact</li>
                    <li><strong>Optimal clouds:</strong> 25-55% coverage creates the best canvas</li>
                    <?php if ($horizonEnabled): ?>
                    <li><strong>Horizon conditions:</strong> <?php echo esc_html($horizonName); ?> weather affects the sky</li>
                    <?php endif; ?>
                    <li><strong>Clean air:</strong> Good visibility = vivid colors</li>
                </ul>
            </div>
            
            <div>
                <h3 style="color: #1a365d; font-weight: 700; font-size: 1.2rem;">Scoring Explained</h3>
                <div class="highlight-box">
                    <p style="margin: 5px 0;"><strong>85-100:</strong> Spectacular - don't miss it!</p>
                    <p style="margin: 5px 0;"><strong>70-84:</strong> Very good - worth your time</p>
                    <p style="margin: 5px 0;"><strong>50-69:</strong> Decent - nice but not extraordinary</p>
                    <p style="margin: 5px 0;"><strong>Below 50:</strong> Skip it or low expectations</p>
                </div>
            </div>
            
            <div>
                <h3 style="color: #1a365d; font-weight: 700; font-size: 1.2rem;">Best Viewing</h3>
                <ul class="factor-list">
                    <li><strong>Timing:</strong> 30 min before to 15 min after sunset</li>
                    <li><strong>Seasons:</strong> Fall/Winter offer dramatic conditions</li>
                    <li><strong>Stay late:</strong> Best colors often come after sunset</li>
                    <li><strong>Look around:</strong> Don't just face west!</li>
                </ul>
            </div>
        </div>
        
        <div class="sunset-section sunset-mt-20">
            <h4><i class="fa fa-database"></i> How We Calculate Scores</h4>
            <p style="margin: 0 0 10px 0;">Real-time data from <strong>OpenWeatherMap</strong> combined with location-specific scoring:</p>
            <ul class="factor-list">
                <li><strong>Cloud Coverage:</strong> 25-55% optimal for dramatic skies</li>
                <li><strong>Visibility:</strong> Critical for color intensity</li>
                <li><strong>Humidity:</strong> 45-75% enhances color saturation</li>
                <li><strong>Wind:</strong> 5-15 mph creates ideal clarity</li>
                <li><strong>Weather Type:</strong> Partly cloudy beats clear or stormy</li>
                <?php if ($horizonEnabled): ?>
                <li><strong>Horizon Contrast:</strong> Comparing conditions at <?php echo esc_html($horizonName); ?></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    
    <!-- Refresh Button -->
    <div class="sunset-center">
        <button onclick="location.reload()" class="refresh-btn">
            <i class="fa fa-refresh"></i> Refresh Forecast
        </button>
    </div>
    
</div>