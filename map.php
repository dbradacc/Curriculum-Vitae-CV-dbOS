<?php
require_once __DIR__ . '/functions.php';

// 1. Session verification
$user = require_login($pdo);

// 2. Fetch points from database
try {
    $stmt = $pdo->query("SELECT * FROM points");
    $points = $stmt->fetchAll();
} catch (PDOException $e) {
    $points = [];
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Travel Map - dbOS</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="assets/css/dbos-core.css">
    <style>
        body,
        html {
            margin: 0;
            padding: 0;
            height: 100%;
            overflow: hidden;
        }

        #map {
            height: 100%;
            width: 100%;
        }

        .map-overlay {
            position: absolute;
            top: 20px;
            left: 20px;
            background: rgba(255, 255, 255, 0.95);
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.15);
            z-index: 1000;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            min-width: 200px;
        }

        .map-overlay h2 {
            margin: 0 0 10px 0;
            font-size: 1.1rem;
            color: #333;
        }

        .map-actions {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .map-btn {
            display: inline-block;
            padding: 8px 16px;
            background: #0078d7;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            font-size: 0.9rem;
            text-align: center;
            transition: background 0.2s;
        }

        .map-btn:hover {
            background: #0063b1;
        }

        .map-btn.secondary {
            background: #f0f0f0;
            color: #333;
        }

        .map-btn.secondary:hover {
            background: #e0e0e0;
        }

        .map-action-btn {
            background: #0078d7;
            color: white;
            border: none;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            cursor: pointer;
            margin-right: 4px;
        }

        .map-action-btn.delete {
            background: #d93025;
        }

        .map-action-btn:hover {
            opacity: 0.9;
        }
    </style>
</head>

<body>

    <div class="map-overlay">
        <h2>Bine ai venit, <?= htmlspecialchars($user['username']) ?>!</h2>
        <div class="map-actions">
            <a href="index.php" class="map-btn">Back to Desktop</a>
            <a href="logout.php" class="map-btn secondary">Logout</a>
        </div>
    </div>

    <div id="map"></div>

    <script>
        function initMap() {
            // Default center (Europe)
            const map = new google.maps.Map(document.getElementById("map"), {
                zoom: 4,
                center: { lat: 48.0, lng: 15.0 },
                mapTypeControl: false,
                streetViewControl: false
            });

            const points = <?= json_encode($points) ?>;

            // Render existing points
            points.forEach(point => {
                addMarker(point);
            });

            // Click map to add new point
            map.addListener("click", (e) => {
                const lat = e.latLng.lat();
                const lng = e.latLng.lng();

                const desc = prompt("Ce oraș/locație ai vizitat aici?");
                if (desc) {
                    savePoint(lat, lng, desc);
                }
            });

            function addMarker(point) {
                // Handle 'long' vs 'lng' depending on DB driver return
                const lng = point.long !== undefined ? point.long : point.lng;

                const marker = new google.maps.Marker({
                    position: { lat: parseFloat(point.lat), lng: parseFloat(lng) },
                    map: map,
                    title: point.description
                });

                // Content with buttons
                const contentString = `
                    <div style="padding:5px;color:black;">
                        <strong id="desc-${point.id}">${point.description}</strong><br>
                        <div style="margin-top:8px;font-size:0.85rem;">
                            <button onclick="editPoint(${point.id}, '${point.description.replace(/'/g, "\\'")}')" class="map-action-btn">Edit</button>
                            <button onclick="deletePoint(${point.id}, this)" class="map-action-btn delete">Delete</button>
                        </div>
                    </div>
                `;

                const infoWindow = new google.maps.InfoWindow({
                    content: contentString
                });

                marker.addListener("click", () => {
                    infoWindow.open(map, marker);
                });

                // Attach marker to DOM element for removal later if needed
                marker.set("id", point.id);
                // We store the marker in a global array or object to reference it for deletion? 
                // Currently, 'deletePoint' only removes the marker if passed the element? 
                // Actually, 'this' in onclick refers to the button. We need to close infoWindow and remove marker.
                // A simpler way: 'deletePoint' reloads page or we implement a marker registry. 
                // Let's implement reloading for simplicity, or just simple DOM removal if we can access the marker.
                // Actually, accessing the marker from the global scope is tricky without a registry. 
                // For this project, reloading the page after update/delete is acceptable and simplest.
            }

            // Expose functions to global window scope so onclick works
            window.editPoint = function (id, currentDesc) {
                const newDesc = prompt("Edit description:", currentDesc);
                if (newDesc !== null && newDesc !== currentDesc) {
                    fetch('api/update_point.php', {
                        method: 'POST',
                        body: JSON.stringify({ id: id, description: newDesc }),
                        headers: { 'Content-Type': 'application/json' }
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                alert("Updated!");
                                location.reload();
                            } else {
                                alert("Error: " + data.error);
                            }
                        });
                }
            };

            window.deletePoint = function (id) {
                if (confirm("Are you sure you want to delete this location?")) {
                    fetch('api/delete_point.php', {
                        method: 'POST',
                        body: JSON.stringify({ id: id }),
                        headers: { 'Content-Type': 'application/json' }
                    })
                        .then(res => res.json())
                        .then(data => {
                            if (data.success) {
                                alert("Deleted!");
                                location.reload();
                            } else {
                                alert("Error: " + data.error);
                            }
                        });
                }
            };

            function savePoint(lat, lng, desc) {
                fetch('api/add_point.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ lat: lat, lng: lng, description: desc })
                })
                    .then(res => res.json())
                    .then(data => {
                        if (data.success) {
                            addMarker({ lat: lat, lng: lng, description: desc });
                        } else {
                            alert("Eroare la salvare: " + (data.error || 'Necunoscută'));
                        }
                    })
                    .catch(err => alert("Eroare conexiune server."));
            }
        }
    </script>
    <!-- 
    IMPORTANT: Replace YOUR_API_KEY with your actual Google Maps API Key.
    Without a valid key, the map will show an error or watermark.
-->
    <script
        src="https://maps.googleapis.com/maps/api/js?key=AIzaSyCqNNrzEI7CdGdsPTKlLvxRY3AIGpU9cTc&loading=async&callback=initMap"
        async defer></script>

</body>

</html>