<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: ../login.php?role=admin'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$db = getDB();
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lat = $_POST['store_lat'] ?? '';
    $lng = $_POST['store_lng'] ?? '';
    
    if ($lat && $lng) {
        // Ensure settings row exists
        $chk = $db->query("SELECT id FROM settings")->fetch();
        if ($chk) {
            $stmt = $db->prepare("UPDATE settings SET store_lat=?, store_lng=? WHERE id=?");
            $stmt->execute([$lat, $lng, $chk['id']]);
        } else {
            $stmt = $db->prepare("INSERT INTO settings (store_lat, store_lng) VALUES (?, ?)");
            $stmt->execute([$lat, $lng]);
        }
        $message = "Store location updated successfully!";
    }
}

// Fetch current
$settings = $db->query("SELECT * FROM settings LIMIT 1")->fetch();
$currentLat = $settings['store_lat'] ?? '28.6139'; // Default ND
$currentLng = $settings['store_lng'] ?? '77.2090';

adminHeader('Settings');
?>
<main style="padding-bottom:40px">
<div class="container" style="padding-top:24px">
  <div class="page-header" style="display:flex;justify-content:space-between;align-items:center">
    <div>
      <h1>⚙️ General Settings</h1>
      <p>Configure store location and core preferences</p>
    </div>
  </div>

  <?php if($message): ?>
    <div class="alert alert-success" style="background:#dcfce7;color:#166534;border:1px solid #4ade80;padding:12px;border-radius:8px;margin-bottom:20px"><?= htmlspecialchars($message) ?></div>
  <?php endif; ?>

  <div class="card">
    <div class="card-header">
      <h3>📍 Store Base Location</h3>
    </div>
    <div class="card-body">
      <p style="color:var(--text-mid);margin-bottom:16px">This location is used as the starting point for all deliveries to calculate distance and delivery fees for customers.</p>
      
      <form method="POST">
        <div class="form-row">
            <div class="form-group">
                <label class="form-label">Store Latitude</label>
                <input type="text" class="form-control" name="store_lat" id="store_lat" value="<?= htmlspecialchars($currentLat) ?>" readonly style="background:#f1f5f9;cursor:not-allowed">
            </div>
            <div class="form-group">
                <label class="form-label">Store Longitude</label>
                <input type="text" class="form-control" name="store_lng" id="store_lng" value="<?= htmlspecialchars($currentLng) ?>" readonly style="background:#f1f5f9;cursor:not-allowed">
            </div>
        </div>

        <div style="margin-bottom: 20px;">
          <label class="form-label">Drag the marker to set your store location:</label>
          <div id="store-map" style="width:100%; height:400px; border-radius:12px; border:1px solid var(--border); z-index: 1;"></div>
        </div>

        <button type="submit" class="btn btn-primary btn-lg">💾 Save Settings</button>
      </form>
    </div>
  </div>

</div>
</main>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const latInput = document.getElementById('store_lat');
    const lngInput = document.getElementById('store_lng');
    const startLat = parseFloat(latInput.value);
    const startLng = parseFloat(lngInput.value);

    // Init map
    const map = L.map('store-map').setView([startLat, startLng], 14);

    // OpenStreetMap tiles (Free)
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    // Custom store icon
    const storeIcon = L.icon({
        iconUrl: 'https://cdn-icons-png.flaticon.com/512/3233/3233959.png',
        iconSize: [40, 40],
        iconAnchor: [20, 40]
    });

    // Add marker
    const marker = L.marker([startLat, startLng], {
        icon: storeIcon,
        draggable: true
    }).addTo(map);

    // Update inputs on drag
    marker.on('dragend', function(e) {
        const position = marker.getLatLng();
        latInput.value = position.lat.toFixed(6);
        lngInput.value = position.lng.toFixed(6);
    });
});
</script>

<?php adminFooter(); ?>
