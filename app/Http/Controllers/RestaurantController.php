<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class RestaurantController extends Controller
{
    public function index()
    {
        return view('restaurants');
    }

    public function search(Request $request, $city = null)
    {
        
        set_time_limit(30); 
        if ($city) {
            $request->merge(['city' => $city]);
        }
        
        
        $request->validate([
            'city' => 'required|string|max:255',
        ]);

        $city = $request->input('city');
        
        try {
            
            $geocodeUrl = "https://nominatim.openstreetmap.org/search?format=json&q=" . urlencode($city);
            $geocodeResponse = Http::withHeaders([
                'User-Agent' => 'Laravel Restaurant Finder/1.0'
            ])->timeout(30)->get($geocodeUrl);
            
            if (!$geocodeResponse->successful()) {
                return $this->handleError($request, 'Map service is temporarily unavailable. Please try again later.', $city);
            }
            
            $geocodeData = $geocodeResponse->json();
            
            if (empty($geocodeData)) {
                return $this->handleError($request, "We couldn't find the city '$city'. Please check the spelling and try again.", $city);
            }
            
            $lat = $geocodeData[0]['lat'];
            $lon = $geocodeData[0]['lon'];
            
            
            $overpassQuery = "[out:json];
            (
              node['amenity'='restaurant'](around:5000, $lat, $lon);
              way['amenity'='restaurant'](around:5000, $lat, $lon);
              relation['amenity'='restaurant'](around:5000, $lat, $lon);
            );
            out body;";

            $response = Http::withHeaders([
                'Content-Type' => 'application/x-www-form-urlencoded'
            ])->timeout(30)->asForm()->post('https://overpass-api.de/api/interpreter', [
                'data' => $overpassQuery
            ]);

            if (!$response->successful()) {
                return $this->handleError($request, 'Map service is temporarily unavailable. Please try again later.', $city);
            }

            $data = $response->json();
            $restaurants = [];
            
            if (isset($data['elements']) && count($data['elements']) > 0) {
                foreach ($data['elements'] as $element) {
                    if (isset($element['tags']['name'])) {
                        $restaurants[] = [
                            'name' => $element['tags']['name'] ?? 'Unnamed Restaurant',
                            'address' => $this->parseOsmAddress($element['tags'], $city),
                            'rating' => $this->generateMockRating()
                        ];
                    }
                }
                // Get up to 10 restaurants
                $restaurants = array_slice($restaurants, 0, 10);
            }

            if (empty($restaurants)) {
                return $this->handleError($request, "We couldn't find any restaurants in $city. Try searching for a larger city nearby.", $city);
            }

            return view('restaurants', [
                'restaurants' => $restaurants, 
                'city' => $city,
                'success' => "Found " . count($restaurants) . " restaurants in $city"
            ]);
            
        } catch (\Exception $e) {
            return $this->handleError($request, 'An unexpected error occurred. Please try again later.', $city);
        }
    }

    private function handleError($request, $message, $city)
    {
        if ($request->isMethod('post')) {
            return back()->with('error', $message)->withInput();
        } else {
            return view('restaurants', [
                'restaurants' => [],
                'city' => $city,
                'error' => $message
            ]);
        }
    }

    private function parseOsmAddress($tags, $city)
    {
        $addressParts = [];
        
        
        if (isset($tags['addr:street'])) {
            $street = $tags['addr:street'];
            if (isset($tags['addr:housenumber'])) {
                $street = $tags['addr:housenumber'] . ' ' . $street;
            }
            $addressParts[] = $street;
        }
        
       
        if (isset($tags['addr:suburb'])) {
            $addressParts[] = $tags['addr:suburb'];
        } else if (isset($tags['addr:district'])) {
            $addressParts[] = $tags['addr:district'];
        }
        
       
        if (isset($tags['addr:postcode'])) {
            $addressParts[] = $tags['addr:postcode'];
        }
        
        
        $addressParts[] = $city;
        
        if (empty($addressParts) || (count($addressParts) === 1 && $addressParts[0] === $city)) {
            if (isset($tags['address'])) {
                return $tags['address'];
            }
            if (isset($tags['addr:full'])) {
                return $tags['addr:full'];
            }
            if (isset($tags['description'])) {
                return $tags['description'];
            }
            return 'Address information not available';
        }
        
        return implode(', ', $addressParts);
    }

    private function generateMockRating()
    {
        return number_format(rand(30, 50) / 10, 1) . '/5.0';
    }
}