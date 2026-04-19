# ShopEase - E-Commerce Platform with GCash Payment

A complete local web application built with XAMPP (Apache + MySQL + PHP) featuring a modern UI, full admin CMS panel, user approval system, and simulated GCash payment integration.

---

## Features

### User System
- User Registration with name, email, phone, and password
- Secure password hashing (bcrypt)
- Default account status: Pending (requires admin approval)
- User Login (only approved users can access)
- User Dashboard with order statistics
- Profile management (edit info, change password)
- Order history with status tracking

### Admin Panel (CMS)
- Separate admin authentication
- Dashboard with analytics cards and revenue chart
- User Management (approve, reject, deactivate, delete)
- Product/Service Management (CRUD with image upload)
- Order Management (view, update status, view payment proof)
- Activity logging

### GCash Payment Integration (Simulated)
- Display GCash QR code and account number
- Users upload payment screenshot as proof
- Admin verifies payment manually
- Order status tracking (Pending -> Paid -> Completed)

### Security Features
- Password hashing with password_hash()
- SQL injection protection with prepared statements
- Session-based authentication
- CSRF token protection
- File upload validation (images only, 5MB limit)
- Secure headers via .htaccess

### UI/UX Features
- Modern responsive design with Bootstrap 5
- Admin sidebar with active state navigation
- Dashboard stat cards with icons
- Modal forms for add/edit actions
- Toast notifications for success/error
- Order timeline visualization
- Search and filter functionality
- Dark mode toggle (admin panel)
- Mobile-responsive layout

---

## Tech Stack

| Technology | Purpose |
|------------|---------|
| PHP 8.x | Backend language |
| MySQL 5.7+ | Database |
| Apache | Web server (via XAMPP) |
| Bootstrap 5 | CSS framework |
| Bootstrap Icons | Icon library |
| Chart.js | Admin revenue charts |
| JavaScript | Frontend interactivity |

---

## Project Structure

```
/xampp/htdocs/shopease/
├── admin/                      # Admin panel
│   ├── includes/
│   │   ├── admin_header.php   # Admin layout header + sidebar
│   │   └── admin_footer.php   # Admin layout footer
│   ├── index.php              # Admin dashboard
│   ├── login.php              # Admin login
│   ├── users.php              # User management
│   ├── products.php           # Product CRUD
│   ├── orders.php             # Order management
│   └── logout.php             # Admin logout
├── assets/
│   ├── css/
│   │   └── style.css          # Custom styles
│   ├── js/
│   │   └── main.js            # JavaScript functionality
│   └── images/                # Product images & GCash QR
├── config/
│   └── database.php           # Database connection
├── includes/
│   ├── header.php             # Public site header + nav
│   ├── footer.php             # Public site footer
│   ├── functions.php          # Helper functions
│   └── auth_check.php         # User authentication check
├── uploads/
│   ├── products/              # Product image uploads
│   └── payments/              # Payment proof uploads
├── .htaccess                  # Security configuration
├── index.php                  # Home page
├── login.php                  # User login
├── register.php               # User registration
├── dashboard.php              # User dashboard
├── profile.php                # User profile
├── products.php               # Services listing
├── checkout.php               # Checkout with GCash payment
├── orders.php                 # User order history
├── logout.php                 # User logout
└── database.sql               # Database setup file
```

---

## Setup Instructions

### Prerequisites
- [XAMPP](https://www.apachefriends.org/) installed on your system
- Web browser (Chrome, Firefox, Edge recommended)

### Step 1: Install XAMPP
1. Download XAMPP from [https://www.apachefriends.org/](https://www.apachefriends.org/)
2. Install XAMPP to your preferred location (default: `C:\xampp` on Windows)
3. Start the XAMPP Control Panel
4. Start **Apache** and **MySQL** services

### Step 2: Copy Project Files
1. Copy the entire `shopease` folder to your XAMPP htdocs directory:
   - **Windows:** `C:\xampp\htdocs\shopease\`
   - **Mac:** `/Applications/XAMPP/htdocs/shopease/`
   - **Linux:** `/opt/lampp/htdocs/shopease/`

### Step 3: Create the Database
1. Open your web browser
2. Navigate to `http://localhost/phpmyadmin`
3. Click on the **SQL** tab
4. Open the `database.sql` file from the project folder
5. Copy the entire SQL content and paste it into the SQL query box
6. Click **Go** to execute

**OR use the Import method:**
1. In phpMyAdmin, click **Import** tab
2. Click **Choose File** and select `database.sql`
3. Click **Import**

The database `ecommerce_db` will be created with all tables and sample data.

### Step 4: Configure Database Connection (if needed)
If your MySQL settings differ from the defaults, edit `config/database.php`:

```php
define('DB_HOST', 'localhost');
define('DB_USERNAME', 'root');      // Your MySQL username
define('DB_PASSWORD', '');          // Your MySQL password (default is empty)
define('DB_NAME', 'ecommerce_db');
```

### Step 5: Set Folder Permissions (Important)
Ensure the uploads folders are writable:

**Windows:**
- Right-click the `uploads` folder -> Properties -> Security -> Edit -> Add `Everyone` -> Check `Full Control`

**Mac/Linux:**
```bash
chmod -R 755 /path/to/xampp/htdocs/shopease/uploads
chmod -R 777 /path/to/xampp/htdocs/shopease/uploads/payments
chmod -R 777 /path/to/xampp/htdocs/shopease/uploads/products
```

### Step 6: Access the Application

**Public Website:**
- Open browser and go to: `http://localhost/shopease/`

**Admin Panel:**
- Navigate to: `http://localhost/shopease/admin/login.php`

---

## Default Login Credentials

### Admin Account
- **Username:** `admin`
- **Password:** `admin123`

### Sample User Accounts
| Email | Password | Status |
|-------|----------|--------|
| john@example.com | password | Approved |
| jane@example.com | password | Approved |
| bob@example.com | password | Pending |
| alice@example.com | password | Pending |

---

## How to Use

### As a User
1. **Register:** Go to the website and click "Sign Up"
   - Fill in your name, email, phone, and password
   - Your account will be in "Pending" status
   
2. **Wait for Approval:** An admin must approve your account before you can log in
   
3. **Login:** Once approved, login with your credentials
   
4. **Browse Services:** View available digital services on the Services page
   
5. **Place Order:**
   - Click "Order Now" on any service
   - Fill in your details and quantity
   - Pay via GCash to the provided number/QR code
   - Upload a screenshot of your payment proof
   - Submit the order
   
6. **Track Orders:** View your order status in the dashboard or My Orders page

### As an Admin
1. **Login:** Go to `http://localhost/shopease/admin/login.php`
   - Use the default admin credentials
   
2. **Dashboard:** View statistics, recent orders, and new users
   
3. **Manage Users:**
   - View all registered users
   - Approve pending users
   - Reject or deactivate accounts
   
4. **Manage Products:**
   - Add new services with images
   - Edit existing services
   - Delete services
   
5. **Manage Orders:**
   - View all orders with customer details
   - View uploaded GCash payment proofs
   - Update order status (Pending -> Paid -> Completed)
   - Delete orders if needed

---

## GCash Payment Flow

```
User places order
       |
       v
User pays via GCash (scan QR or send to number)
       |
       v
User uploads payment screenshot as proof
       |
       v
Admin views order and payment proof
       |
       v
Admin updates status: Pending -> Paid -> Completed
       |
       v
User sees updated order status in dashboard
```

---

## Security Notes

- All passwords are hashed using PHP's `password_hash()` function with bcrypt
- Database queries use prepared statements to prevent SQL injection
- File uploads are validated (only images, max 5MB)
- Sessions are used for authentication
- CSRF tokens are generated for form submissions
- .htaccess provides additional security headers

---

## Troubleshooting

### "Connection failed" Error
- Make sure Apache and MySQL are running in XAMPP Control Panel
- Check that the database `ecommerce_db` exists in phpMyAdmin
- Verify database credentials in `config/database.php`

### "Access denied" for Uploads
- Ensure the `uploads/` folder and subfolders have write permissions
- On Windows: Right-click folder -> Properties -> Security -> Allow write access

### Images Not Showing
- Make sure the `assets/images/` folder contains the image files
- Check that the image paths in the database match the actual file locations

### Session Issues
- Clear browser cookies and cache
- Check that PHP sessions are enabled in XAMPP

---

## Customization

### Change GCash Number
Edit the checkout page in `checkout.php`:
```php
<div class="gcash-number">
    <i class="bi bi-phone me-2"></i>0917-123-4567  <!-- Change this -->
</div>
```

### Replace GCash QR Code
Replace the image at `assets/images/gcash-qr.jpg` with your own QR code

### Add More Products
Use the admin panel or insert directly into the `products` table in phpMyAdmin

### Change Brand Name
The brand name "ShopEase" appears in:
- `includes/header.php` - Navbar brand
- `includes/footer.php` - Footer brand
- `admin/includes/admin_header.php` - Admin sidebar brand

---

## License

This project is for educational and local development purposes.

---

## Support

For issues or questions:
1. Check the Troubleshooting section above
2. Verify your XAMPP installation
3. Check Apache and MySQL error logs in the XAMPP Control Panel
