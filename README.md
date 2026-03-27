# 🛒 Supermart - Your Fresh & Fast Supermarket Clone

Supermart is a modern, real-time supermarket application (Blinkit clone) designed for a seamless grocery shopping experience. Built with a robust PHP/MySQL backend and a dynamic JavaScript frontend, it features real-time order tracking, comprehensive product management, and a premium user interface.

## 🚀 Key Features

### 📍 Real-Time Order Tracking
- **Live Maps:** Integrated **Leaflet.js** and **OpenStreetMap** for high-accuracy route visualization.
- **Persistent Polling:** The tracking page updates the delivery partner's location in real-time until the order hits your doorstep.
- **Dynamic UI:** Shows delivery hero details (Name, Contact) and a live order summary with product images.
- **Auto-Redirect:** Immediate transition from payment to the tracking experience.

### 🍱 Product Variants & Customization
- **Flexible Options:** Supports multiple variants for a single product (e.g., Lays 50g, 100g, 200g) with unique pricing and stock.
- **Integer Packet Logic:** Ensures customers order whole packets for fixed-quantity items.
- **Unit Management:** Detailed weight/volume units (kg, g, L, ml, pcs) for accurate inventory tracking.

### 💳 Modern Payment & Checkout
- **Simulated UPI Flow:** An interactive 4-digit PIN-protected UPI payment interface.
- **Distance Fees:** Automatic delivery fee calculation (₹4/km) based on customer vs. store coordinates.
- **Seamless Flow:** One-click checkout with address validation and real-time total updates.

### 🛠️ Powerful Admin Panel
- **Inventory Control:** Add/Edit products with dynamic variant rows.
- **Order Management:** Assign delivery partners and update order statuses.
- **Promotional Banners:** Customizable homepage sliders for rotating special offers and advertisements.

## 💻 Tech Stack

- **Frontend:** HTML5, CSS3 (Modern Glassmorphism & Animations), JavaScript (Vanilla ES6)
- **Backend:** PHP 7.4+ (PDO for Database)
- **Database:** MySQL / MariaDB
- **Maps:** Leaflet.js with OpenStreetMap API

## 📋 Installation & Setup

1. **Clone the Project:**
   ```bash
   git clone https://github.com/yourusername/supermarket.git
   ```
2. **Setup Database:**
   - Create a database named `supermart_db`.
   - Import the provided SQL structure (e.g., `supermart_db.sql`).
3. **Configure Environment:**
   - Update `config/db.php` with your database credentials.
4. **Deploy:**
   - Move the project to your web server root (e.g., `htdocs` for XAMPP).
   - Access the application at `http://localhost/supermart`.

## 📸 Screenshots

| Customer Dashboard | Live Tracking Map | Admin Product Variants |
| :---: | :---: | :---: |
| ![Dashboard](https://via.placeholder.com/300x200?text=Supermart+Dashboard) | ![Map](https://via.placeholder.com/300x200?text=Live+Tracking) | ![Variants](https://via.placeholder.com/300x200?text=Product+Variants) |

---
*Created with ❤️ for the Modern Grocery Experience.*
