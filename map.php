<?php
$ch = curl_init();
$heatPoints = [];
$sattelite = ["VIIRS_NOAA21_NRT", "VIIRS_NOAA20_NRT", "VIIRS_SNPP_NRT", "MODIS_NRT"];
foreach ($sattelite as $s) {
  curl_setopt($ch, CURLOPT_URL, "https://firms.modaps.eosdis.nasa.gov/api/area/csv/0a71a8a396ac9125b8ca165bb121b102/$s/39.0,38.0,51.3,45.0/5");
  curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
  curl_setopt($ch, CURLOPT_CAINFO, 'I:/Ampps/php/extras/ssl/cacert.pem');

  $response = curl_exec($ch);

  if (curl_errno($ch)) {
    echo 'Error: ' . curl_error($ch);
  } else {
    $lines = explode("\n", trim($response));
    $header = str_getcsv(array_shift($lines));
    $hotspots = [];

    foreach ($lines as $line) {
      if (trim($line) === '')
        continue;
      $cols = str_getcsv($line);
      if (count($cols) !== count($header))
        continue;
      $row = array_combine($header, $cols);
      if (!isset($row['latitude'], $row['longitude'], $row['frp']))
        continue;

      $hotspots[] = [
        'lat' => (float) $row['latitude'],
        'lng' => (float) $row['longitude'],
        'frp' => (float) $row['frp'],
        'confidence' => $row['confidence'],
      ];
    }

    foreach ($hotspots as $h) {
      $weight = max(0.55, min(1.0, $h['frp'] / 15));
      $heatPoints[] = [$h['lat'], $h['lng'], $weight];
    }
  }
}

curl_close($ch);
?>
<!DOCTYPE html>
<html>

<head>
  <meta charset="utf-8" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

  <link rel="stylesheet" href="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.css">
  <script src="https://unpkg.com/maplibre-gl@4.7.1/dist/maplibre-gl.js"></script>
  <script src="https://unpkg.com/@maplibre/maplibre-gl-leaflet@0.1.4/leaflet-maplibre-gl.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/leaflet.heat@1.0.1/dist/leaflet-heat-global.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet-velocity@2.1.4/dist/leaflet-velocity.min.css">
  <script src="https://cdn.jsdelivr.net/npm/leaflet-velocity@2.1.4/dist/leaflet-velocity.min.js"></script>

  <style>
    body {
      margin: 0;
      background-color: #6971a9;
    }

    #map {
      width: 100vw;
      height: 100dvh;
    }

    #weather-btn {
      transform: scale(1);
      background-color: rgba(59, 78, 246, 0.05);
      border: 1px solid rgba(44, 52, 68, 0.62);
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      z-index: 1000;
      border-radius: 15px;
      font-size: 22px;
      padding: 12px 24px;
      color: white;
      letter-spacing: 0.1em;
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.35);
      cursor: pointer;
      transition: transform 0.18s ease, background-color 0.18s ease;
    }

    #weather-btn:active {
      transform: scale(0.96);
    }

    #weather-btn:hover {
      background-color: rgba(59, 131, 246, 0.3);
      transform: scale(1.02);
    }

    #wind-btn {
      transform: scale(1);
      background-color: rgba(59, 78, 246, 0.05);
      border: 1px solid rgba(44, 52, 68, 0.62);
      font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "SF Pro Display", "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      z-index: 1000;
      border-radius: 15px;
      font-size: 22px;
      padding: 12px 24px;
      color: white;
      letter-spacing: 0.1em;
      backdrop-filter: blur(16px) saturate(180%);
      -webkit-backdrop-filter: blur(16px) saturate(180%);
      box-shadow: 0 4px 20px rgba(0, 0, 0, 0.2), inset 0 1px 0 rgba(255, 255, 255, 0.35);
      cursor: pointer;
      transition: transform 0.18s ease, background-color 0.18s ease;
    }

    #wind-btn:active {
      transform: scale(0.96);
    }

    #wind-btn:hover {
      background-color: rgba(59, 131, 246, 0.3);
      transform: scale(1.02);
    }

    #header {
      position: fixed;
      top: 10px;
      right: 10px;
      z-index: 1000;
      display: flex;
      gap: 10px;
      display: flex;
    }
  </style>
</head>

<body>
  <div id="map"></div>
  <div id="header">
    <button id="weather-btn">weather</button>
    <button id="wind-btn">wind</button>
  </div>

  <script>
    var map = L.map('map', {
      center: [42, 43.6],
      zoom: 7,
      minZoom: 8,
      maxBounds: [
        [38.0, 37.0],
        [45.0, 51.3]
      ],
      maxBoundsViscosity: 0.6,
      zoomSnap: 1,
      zoomAnimation: 0,
      wheelPxPerZoomLevel: 180
    });

    L.maplibreGL({
      style: 'https://tiles.openfreemap.org/styles/fiord'
    }).addTo(map);

    var points = <?php echo json_encode($heatPoints); ?>;

    var heat = L.heatLayer(points, {
      radius: 50,
      blur: 39,
      minOpacity: 0.45,
      max: 1.0,
      maxZoom: 12,
      gradient: {
        0.2: '#240046',
        0.45: '#9d0208',
        0.7: '#f48c06',
        0.9: '#ffba08',
        1.0: '#ffffff'
      }
    }).addTo(map);


    let velocityLayer = null;
    let windison = false;
    const windbutton = document.getElementById('wind-btn');

    fetch("https://raw.githubusercontent.com/onaci/leaflet-velocity/master/demo/wind-global.json")
      .then(res => res.json())
      .then(data => {
        velocityLayer = L.velocityLayer({
          displayValues: true,
          displayOptions: {
            velocityType: "Global Wind",
            position: "bottomleft",
            emptyString: "No wind data"
          },
          data: data,
          maxVelocity: 15
        });
      });

    windbutton.addEventListener('click', () => {
      if (!velocityLayer) return;
      if (windison) {
        velocityLayer.removeFrom(map);
      } else {
        velocityLayer.addTo(map);
      }
      windison = !windison;
    });

  </script>
</body>

</html>