<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Restaurant Finder</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background-color: #f8f9fa;
            color: #333;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .form-container {
            background-color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        .search-form {
            display: flex;
            gap: 10px;
            margin-bottom: 15px;
        }
        input[type="text"] {
            flex: 1;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        input[type="text"]:focus {
            outline: none;
            border-color: #4CAF50;
            box-shadow: 0 0 0 2px rgba(76, 175, 80, 0.2);
        }
        button {
            padding: 12px 25px;
            background-color: #4CAF50;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
            transition: background-color 0.3s;
        }
        button:hover {
            background-color: #45a049;
        }
        button:disabled {
            background-color: #cccccc;
            cursor: not-allowed;
        }
        .info-note {
            color: #666;
            font-size: 14px;
            margin-top: 10px;
            padding: 10px;
            background-color: #f0f7ff;
            border-radius: 4px;
            border-left: 4px solid #4CAF50;
        }
        .results-container {
            margin-top: 20px;
        }
        .results-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }
        .restaurant {
            background-color: white;
            border: 1px solid #e0e0e0;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .restaurant:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        .restaurant h3 {
            margin: 0 0 10px 0;
            color: #2c3e50;
            font-size: 20px;
        }
        .restaurant p {
            margin: 5px 0;
            color: #555;
        }
        .rating {
            display: inline-block;
            background-color: #ffc107;
            color: #333;
            padding: 3px 8px;
            border-radius: 12px;
            font-weight: bold;
            font-size: 14px;
        }
        .error {
            color: #d32f2f;
            margin: 15px 0;
            padding: 15px;
            background-color: #ffebee;
            border-radius: 8px;
            border-left: 4px solid #d32f2f;
        }
        .success {
            color: #388e3c;
            margin: 15px 0;
            padding: 15px;
            background-color: #e8f5e9;
            border-radius: 8px;
            border-left: 4px solid #388e3c;
        }
        .no-results {
            text-align: center;
            padding: 40px 30px;
            color: #666;
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
            margin: 20px 0;
        }
        .no-results h3 {
            color: #d32f2f;
            margin-bottom: 15px;
        }
        .no-results p {
            margin-bottom: 20px;
        }
        .suggestion-list {
            text-align: left;
            max-width: 400px;
            margin: 0 auto;
        }
        .suggestion-list li {
            margin-bottom: 8px;
        }
        .address-not-available {
            color: #999;
            font-style: italic;
        }
        .loading {
            display: none;
            text-align: center;
            padding: 30px 20px;
        }
        .loading-spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #4CAF50;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto 15px;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        @media (max-width: 600px) {
            .search-form {
                flex-direction: column;
            }
            input[type="text"] {
                margin-bottom: 10px;
            }
            .results-header {
                flex-direction: column;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>🍽️ Restaurant Finder</h1>
        <p>Discover great places to eat in any city</p>
    </div>
    
    <div class="form-container">
        <form class="search-form" action="{{ route('restaurants.search') }}" method="POST" id="searchForm">
            @csrf
            <input type="text" name="city" placeholder="Enter city name (e.g., Mumbai, Pune, Indore)" value="{{ old('city', $city ?? '') }}" required>
            <button type="submit" id="submitButton">Find Restaurants</button>
        </form>
        <div class="info-note">
            <strong>Note:</strong> Using OpenStreetMap data. Some restaurants might have incomplete address information.<br>
            Try cities like Mumbai, Pune, Nashik, or Jaipur for best results.
        </div>
    </div>

    <div class="loading" id="loadingIndicator">
        <div class="loading-spinner"></div>
        <p>Searching for restaurants in <span id="loadingCity"></span>...</p>
    </div>

    @if(session('error'))
        <div class="error">
            <h3>Oops! We couldn't find any restaurants</h3>
            <p>{{ session('error') }}</p>
            
            @if(strpos(session('error'), 'couldn\'t find any restaurants') !== false)
            <div class="suggestion-list">
                <p>Try searching for one of these popular cities:</p>
                <ul>
                    <li><a href="{{ url('/search/Mumbai') }}">Mumbai</a></li>
                    <li><a href="{{ url('/search/Pune') }}">Pune</a></li>
                    <li><a href="{{ url('/search/Nashik') }}">Nashik</a></li>
                    <li><a href="{{ url('/search/Jaipur') }}">Jaipur</a></li>
                    <li><a href="{{ url('/search/Indore') }}">Indore</a></li>
                </ul>
            </div>
            @endif
        </div>
    @endif

    @if(isset($error))
        <div class="error">
            <h3>Oops! We couldn't find any restaurants</h3>
            <p>{{ $error }}</p>
            
            @if(strpos($error, 'couldn\'t find any restaurants') !== false)
            <div class="suggestion-list">
                <p>Try searching for one of these popular cities:</p>
                <ul>
                    <li><a href="{{ url('/search/Mumbai') }}">Mumbai</a></li>
                    <li><a href="{{ url('/search/Pune') }}">Pune</a></li>
                    <li><a href="{{ url('/search/Nashik') }}">Nashik</a></li>
                    <li><a href="{{ url('/search/Jaipur') }}">Jaipur</a></li>
                    <li><a href="{{ url('/search/Indore') }}">Indore</a></li>
                </ul>
            </div>
            @endif
        </div>
    @endif

    @if(session('success'))
        <div class="success">
            {{ session('success') }}
        </div>
    @endif

    @if(isset($success))
        <div class="success">
            {{ $success }}
        </div>
    @endif

    @if(isset($restaurants) && isset($city) && count($restaurants) > 0)
        <div class="results-container">
            <div class="results-header">
                <h2>Restaurants in {{ $city }}</h2>
                <div class="success">Found {{ count($restaurants) }} restaurant(s)</div>
            </div>
            
            @foreach($restaurants as $restaurant)
                <div class="restaurant">
                    <h3>{{ $restaurant['name'] }}</h3>
                    <p>
                        <strong>📍 Address:</strong> 
                        @if(strpos($restaurant['address'], 'not available') === false)
                            {{ $restaurant['address'] }}
                        @else
                            <span class="address-not-available">{{ $restaurant['address'] }}</span>
                        @endif
                    </p>
                    <p><strong>⭐ Rating:</strong> <span class="rating">{{ $restaurant['rating'] }}</span></p>
                </div>
            @endforeach
        </div>
    @elseif(isset($restaurants) && isset($city) && count($restaurants) === 0)
        <div class="no-results">
            <h3>🍽️ No restaurants found in {{ $city }}</h3>
            <p>We couldn't find any restaurants in "{{ $city }}". This could be because:</p>
            <ul class="suggestion-list">
                <li>The city name might be misspelled</li>
                <li>It might be a very small town with no restaurants in our database</li>
                <li>OpenStreetMap might not have restaurant data for this area</li>
            </ul>
            <p>Try searching for a larger city nearby or check the spelling.</p>
            <div class="suggestion-list">
                <p>Popular cities with good restaurant data:</p>
                <ul>
                    <li><a href="{{ url('/search/Mumbai') }}">Mumbai</a></li>
                    <li><a href="{{ url('/search/Pune') }}">Pune</a></li>
                    <li><a href="{{ url('/search/Nashik') }}">Nashik</a></li>
                    <li><a href="{{ url('/search/Jaipur') }}">Jaipur</a></li>
                    <li><a href="{{ url('/search/Indore') }}">Indore</a></li>
                </ul>
            </div>
        </div>
    @endif

    <script>
        document.getElementById('searchForm').addEventListener('submit', function() {
            var city = document.querySelector('input[name="city"]').value;
            document.getElementById('loadingCity').textContent = city;
            document.getElementById('loadingIndicator').style.display = 'block';
            document.getElementById('submitButton').disabled = true;
        });
        
        @if(old('city'))
            document.querySelector('input[name="city"]').value = "{{ old('city') }}";
        @endif
    </script>
</body>
</html>