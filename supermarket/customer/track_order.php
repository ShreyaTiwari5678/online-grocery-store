<?php
session_start();
if (!isset($_SESSION['user_id'])) { header('Location: ../login.php'); exit; }
require_once '../config/db.php';
require_once 'header.php';

$orderId = $_GET['id'] ?? 0;
$userId = $_SESSION['user_id'];
$db = getDB();

$stmt = $db->prepare("SELECT order_code, status, distance_km FROM orders WHERE id=? AND user_id=?");
$stmt->execute([$orderId, $userId]);
$order = $stmt->fetch();

if (!$order) {
    die("Order not found or unauthorized.");
}

customerHeader('Track Order', '');
?>
<main style="padding-bottom:32px">
<div class="container" style="padding-top:24px; max-width:800px">
  <div class="page-header" style="display:flex; justify-content:space-between; align-items:center">
    <div>
      <h1>📍 Live Tracking</h1>
      <p>Order <strong style="color:var(--primary)"><?= htmlspecialchars($order['order_code']) ?></strong> • <?= number_format($order['distance_km'],1) ?> km</p>
    </div>
    <a href="orders.php" class="btn btn-outline btn-sm">← Back to Orders</a>
  </div>

  <!-- MAP SECTION -->
  <div id="map-container" class="card" style="overflow:hidden; margin-bottom:24px">
    <div id="tracking-map" style="width:100%; height:450px; z-index:1;"></div>
    <div class="card-body" style="background:var(--card-bg); display:flex; justify-content:space-between; align-items:center; border-top:1px solid var(--border)">
      <div>
        <div style="color:var(--text-lite); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:4px">CURRENT STATUS</div>
        <div style="font-weight:800; font-size:18px; color:var(--primary)" id="status-label">
          <?= strtoupper(str_replace('_', ' ', $order['status'])) ?>
        </div>
      </div>
      <div style="text-align:right">
        <div style="color:var(--text-lite); font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1px; margin-bottom:4px">LAST UPDATED</div>
        <div style="font-weight:700; font-size:15px; color:var(--text-dark)" id="time-label">Just now</div>
      </div>
    </div>
  </div>

  <!-- DELIVERED SUCCESS (Hidden by default) -->
  <div id="delivered-section" class="card text-center" style="display:none; padding:60px 30px; margin-bottom:24px; animation: fadeInUp 0.5s ease">
    <div style="font-size:80px; margin-bottom:20px">✅</div>
    <h2 style="font-size:32px; font-weight:800; color:var(--primary); margin-bottom:12px">Order Delivered!</h2>
    <p style="color:var(--text-lite); font-size:18px; margin-bottom:32px">We hope you enjoy your fresh products from Supermart.</p>
    <div style="display:flex; gap:12px; justify-content:center">
      <a href="index.php" class="btn btn-primary btn-lg" style="padding:14px 40px">Shop More</a>
      <a href="orders.php" class="btn btn-outline btn-lg" style="padding:14px 40px">Order History</a>
    </div>
  </div>

  <div style="display:grid; grid-template-columns:1fr 1.2fr; gap:20px; align-items:start">
    <!-- LEFT: Driver Details -->
    <div id="driver-card" class="card" style="position:sticky; top:20px">
      <div class="card-header"><h3 style="margin:0; font-size:18px">🚴 Delivery Partner</h3></div>
      <div class="card-body">
        <div style="display:flex; align-items:center; gap:16px; margin-bottom:20px">
          <div id="driver-avatar" style="width:60px; height:60px; border-radius:50%; background:var(--primary); color:#000; display:flex; align-items:center; justify-content:center; font-size:24px; font-weight:800">
            ?
          </div>
          <div>
            <div id="driver-name" style="font-weight:800; font-size:18px; color:var(--text-dark)">Assigning soon...</div>
            <div style="font-size:13px; color:var(--text-lite)">Your delivery hero</div>
          </div>
        </div>
        <a id="driver-call" href="#" class="btn btn-outline btn-block" style="border-radius:12px; font-weight:700; display:none; align-items:center; justify-content:center; gap:8px">
          📞 Contact Partner
        </a>
      </div>
    </div>

    <!-- RIGHT: Order Summary -->
    <div class="card">
        <div class="card-header"><h3 style="margin:0; font-size:18px">🛒 Order Summary</h3></div>
        <div id="items-list" class="card-body" style="padding:0">
            <!-- Items injected here -->
            <div style="padding:40px; text-align:center; color:var(--text-lite)">Loading order details...</div>
        </div>
        <div class="card-footer" style="background:var(--bg-page); padding:16px 20px; border-top:1px solid var(--border)">
            <div style="display:flex; justify-content:space-between; align-items:center">
                <span style="font-weight:600; color:var(--text-lite)">Total Distance</span>
                <span style="font-weight:800; color:var(--text-dark)"><?= number_format($order['distance_km'], 1) ?> km</span>
            </div>
        </div>
    </div>
  </div>

</div>
</main>

<!-- Leaflet CSS & JS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>

<script>
document.addEventListener('DOMContentLoaded', () => {
    let map = null;
    let storeMarker = null;
    let customerMarker = null;
    let partnerMarker = null;
    let routeLine = null;

    const storeIcon = L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/3233/3233959.png', iconSize: [40, 40], iconAnchor:[20,40] });
    const customerIcon = L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/2555/2555572.png', iconSize: [40, 40], iconAnchor:[20,40] });
    const partnerIcon = L.icon({ iconUrl: 'https://cdn-icons-png.flaticon.com/512/2983/2983606.png', iconSize: [48, 48], iconAnchor:[24,24] });

    function initMap(storeData, customerData) {
        map = L.map('tracking-map').setView([customerData.lat, customerData.lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        }).addTo(map);

        storeMarker = L.marker([storeData.lat, storeData.lng], {icon: storeIcon}).addTo(map).bindPopup("<b>Supermart Store</b>");
        customerMarker = L.marker([customerData.lat, customerData.lng], {icon: customerIcon}).addTo(map).bindPopup("<b>Your Delivery Location</b>");

        // Fit bounds to show both initially
        const group = new L.featureGroup([storeMarker, customerMarker]);
        map.fitBounds(group.getBounds(), {padding: [50, 50]});
        
        // Draw route line
        routeLine = L.polyline([[storeData.lat, storeData.lng], [customerData.lat, customerData.lng]], {color: '#3b82f6', weight: 4, dashArray: '10, 10'}).addTo(map);
    }

    let polling = true;
    let itemsRendered = false;

    function fetchLocation() {
        if (!polling) return;
        fetch(`../api/get_location.php?order_id=<?= $orderId ?>`)
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                // Check if delivered
                if (data.status === 'delivered') {
                    polling = false;
                    document.getElementById('map-container').style.display = 'none';
                    document.getElementById('delivered-section').style.display = 'block';
                    return;
                }

                if(!map && data.store.lat && data.customer.lat) {
                    initMap(data.store, data.customer);
                }
                
                document.getElementById('status-label').textContent = data.status.replace(/_/g, ' ').toUpperCase();
                const now = new Date();
                document.getElementById('time-label').textContent = now.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit', second:'2-digit'});

                // Update Partner info
                if(data.partner && data.partner.name) {
                    document.getElementById('driver-card').style.display = 'block';
                    document.getElementById('driver-name').textContent = data.partner.name;
                    document.getElementById('driver-avatar').textContent = data.partner.name.charAt(0).toUpperCase();
                    if(data.partner.phone) {
                        document.getElementById('driver-call').href = 'tel:' + data.partner.phone;
                        document.getElementById('driver-call').style.display = 'flex';
                    } else {
                        document.getElementById('driver-call').style.display = 'none';
                    }

                    if(data.partner.lat) {
                        const pLat = parseFloat(data.partner.lat);
                        const pLng = parseFloat(data.partner.lng);
                        if(!partnerMarker) {
                            partnerMarker = L.marker([pLat, pLng], {icon: partnerIcon, zIndexOffset: 1000}).addTo(map).bindPopup("<b>Delivery Partner</b>");
                        } else {
                            partnerMarker.setLatLng([pLat, pLng]);
                        }
                        map.panTo(new L.LatLng(pLat, pLng)); 
                    }
                }

                // Render Items (Only once)
                const listEl = document.getElementById('items-list');
                if (data.items && !itemsRendered) {
                    itemsRendered = true;
                    listEl.innerHTML = data.items.map(it => `
                        <div style="display:flex; align-items:center; gap:12px; padding:16px 20px; border-bottom:1px solid var(--border)">
                            <div style="width:50px; height:50px; border-radius:10px; border:1px solid var(--border); overflow:hidden; background:#f5f5f5; display:flex; align-items:center; justify-content:center; flex-shrink:0">
                                ${it.image ? `<img src="../${it.image}" style="width:100%; height:100%; object-fit:cover">` : '<span style="font-size:24px">🛒</span>'}
                            </div>
                            <div style="flex:1">
                                <div style="font-weight:700; color:var(--text-dark); font-size:15px">${it.name}</div>
                                <div style="font-size:13px; color:var(--text-lite)">${it.unit} × ${it.quantity}</div>
                            </div>
                            <div style="font-weight:800; color:var(--text-dark)">₹${(parseFloat(it.price) * parseFloat(it.quantity)).toFixed(2)}</div>
                        </div>
                    `).join('');
                }
            }
        }).catch(err => console.error(err));
    }

    // Initial fetch
    fetchLocation();
    
    // Poll every 5 seconds
    setInterval(fetchLocation, 5000);
});
</script>

<?php customerFooter(); ?>
