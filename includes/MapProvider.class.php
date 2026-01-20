<?php
// includes/MapProvider.class.php

class MapProvider {
    private static $instance = null;
    private $provider;
    private $config;
    
    private function __construct() {
        $this->loadConfig();
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new MapProvider();
        }
        return self::$instance;
    }
    
    private function loadConfig() {
        // Load configuration from config file
        $this->config = [
            'google' => [
                'api_key' => defined('GOOGLE_MAPS_API_KEY') ? GOOGLE_MAPS_API_KEY : '',
                'default_lat' => defined('MAP_DEFAULT_LAT') ? MAP_DEFAULT_LAT : 0,
                'default_lng' => defined('MAP_DEFAULT_LNG') ? MAP_DEFAULT_LNG : 0,
                'default_zoom' => defined('MAP_DEFAULT_ZOOM') ? MAP_DEFAULT_ZOOM : 12
            ],
            'openstreetmap' => [
                'api_key' => '', // OpenStreetMap doesn't need API key
                'default_lat' => defined('MAP_DEFAULT_LAT') ? MAP_DEFAULT_LAT : 0,
                'default_lng' => defined('MAP_DEFAULT_LNG') ? MAP_DEFAULT_LNG : 0,
                'default_zoom' => defined('MAP_DEFAULT_ZOOM') ? MAP_DEFAULT_ZOOM : 12,
                'tile_url' => 'https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png',
                'attribution' => '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            ]
        ];
        
        // Determine current provider (default to google if not set)
        $this->provider = defined('MAP_PROVIDER') ? MAP_PROVIDER : 'google';
        
        // Validate provider
        if (!in_array($this->provider, ['google', 'openstreetmap'])) {
            $this->provider = 'google';
        }
    }
    
    public function getProviderType() {
        return $this->provider;
    }
    
    public function getApiKey() {
        return $this->config[$this->provider]['api_key'] ?? '';
    }
    
    public function getDefaultCenter() {
        return [
            'lat' => $this->config[$this->provider]['default_lat'],
            'lng' => $this->config[$this->provider]['default_lng']
        ];
    }
    
    public function getDefaultZoom() {
        return $this->config[$this->provider]['default_zoom'];
    }
    
    public function getConfig() {
        return [
            'provider' => $this->provider,
            'center' => $this->getDefaultCenter(),
            'zoom' => $this->getDefaultZoom(),
            'api_key' => $this->getApiKey()
        ];
    }
    
    public function getTileConfig() {
        if ($this->provider !== 'openstreetmap') {
            return null;
        }
        
        return [
            'url' => $this->config['openstreetmap']['tile_url'],
            'attribution' => $this->config['openstreetmap']['attribution'],
            'max_zoom' => 19
        ];
    }
    
    public function switchProvider($newProvider) {
        if (!in_array($newProvider, ['google', 'openstreetmap'])) {
            throw new Exception("Invalid map provider: $newProvider");
        }
        
        $oldProvider = $this->provider;
        $this->provider = $newProvider;
        
        // You might want to save this setting to database or config file
        // For now, we'll just change it for the current session
        
        return [
            'old' => $oldProvider,
            'new' => $newProvider
        ];
    }
    
    public function getProviderFeatures() {
        $features = [
            'google' => [
                'traffic' => true,
                'satellite' => true,
                'street_view' => true,
                'directions' => true,
                'geocoding' => true,
                'requires_api_key' => true,
                'cost' => 'paid (with free tier)'
            ],
            'openstreetmap' => [
                'traffic' => false,
                'satellite' => false, // Can add satellite via other tile providers
                'street_view' => false,
                'directions' => true, // Via OSRM or other services
                'geocoding' => true, // Via Nominatim
                'requires_api_key' => false,
                'cost' => 'free'
            ]
        ];
        
        return $features[$this->provider] ?? [];
    }
    
    public function getGeocodingUrl($address) {
        switch ($this->provider) {
            case 'google':
                $apiKey = $this->getApiKey();
                return "https://maps.googleapis.com/maps/api/geocode/json?address=" . 
                       urlencode($address) . "&key=$apiKey";
                
            case 'openstreetmap':
                return "https://nominatim.openstreetmap.org/search?format=json&q=" . 
                       urlencode($address) . "&limit=1";
                
            default:
                return null;
        }
    }
    
    public function getReverseGeocodingUrl($lat, $lng) {
        switch ($this->provider) {
            case 'google':
                $apiKey = $this->getApiKey();
                return "https://maps.googleapis.com/maps/api/geocode/json?latlng=$lat,$lng&key=$apiKey";
                
            case 'openstreetmap':
                return "https://nominatim.openstreetmap.org/reverse?format=json&lat=$lat&lon=$lng&zoom=18";
                
            default:
                return null;
        }
    }
    
    public function getDirectionsUrl($origin, $destination, $mode = 'driving') {
        switch ($this->provider) {
            case 'google':
                $apiKey = $this->getApiKey();
                return "https://maps.googleapis.com/maps/api/directions/json?" .
                       "origin=$origin&destination=$destination&mode=$mode&key=$apiKey";
                
            case 'openstreetmap':
                // Using OSRM (Open Source Routing Machine)
                return "http://router.project-osrm.org/route/v1/driving/$origin;$destination?" .
                       "overview=full&geometries=geojson";
                
            default:
                return null;
        }
    }
    
    public function parseGeocodingResponse($response) {
        switch ($this->provider) {
            case 'google':
                $data = json_decode($response, true);
                if ($data['status'] === 'OK' && !empty($data['results'])) {
                    $result = $data['results'][0];
                    return [
                        'address' => $result['formatted_address'],
                        'latitude' => $result['geometry']['location']['lat'],
                        'longitude' => $result['geometry']['location']['lng']
                    ];
                }
                break;
                
            case 'openstreetmap':
                $data = json_decode($response, true);
                if (!empty($data)) {
                    $result = $data[0];
                    return [
                        'address' => $result['display_name'],
                        'latitude' => $result['lat'],
                        'longitude' => $result['lon']
                    ];
                }
                break;
        }
        
        return null;
    }
    
    public function getMapScriptUrl() {
        switch ($this->provider) {
            case 'google':
                $apiKey = $this->getApiKey();
                return "https://maps.googleapis.com/maps/api/js?key=$apiKey&callback=initMap&libraries=places";
                
            case 'openstreetmap':
                // Leaflet is loaded separately
                return null;
                
            default:
                return null;
        }
    }
    
    public function getMapInitScript() {
        $config = json_encode($this->getConfig());
        
        return "
            <script>
                const mapProviderConfig = $config;
                
                function initMapProvider() {
                    const provider = mapProviderConfig.provider;
                    
                    switch(provider) {
                        case 'google':
                            return initGoogleMap();
                        case 'openstreetmap':
                            return initOpenStreetMap();
                        default:
                            console.error('Unsupported map provider:', provider);
                            return null;
                    }
                }
            </script>
        ";
    }
}
?>