# E-Commerce Order Management System API

A comprehensive RESTful API for managing e-commerce operations including products, inventory, orders, and user authentication with role-based access control.

## 🚀 Features

### Authentication & Authorization
- JWT-based authentication with access and refresh tokens
- Role-based access control (Admin, Vendor, Customer)
- Secure token refresh mechanism
- Protected routes with middleware

### Product Management
- Full CRUD operations for products and variants
- Product search with full-text indexing
- Bulk product import via CSV
- Inventory tracking per product variant
- Low stock alerts via queue jobs

### Order Processing
- Multi-item order creation with inventory validation
- Order status workflow: Pending → Processing → Shipped → Delivered → Cancelled
- Automatic inventory reservation and deduction
- Order cancellation with inventory rollback
- PDF invoice generation
- Email notifications for order updates

### Inventory Management
- Real-time inventory tracking
- Reserved quantity management
- Available quantity calculation
- Low stock threshold alerts
- Automatic stock updates on order lifecycle

### Performance & Scalability
- Repository pattern for data access layer
- Service layer for business logic
- Event-driven architecture with listeners
- Queue jobs for async operations
- Database indexing on critical fields
- Query optimization with eager loading
- API rate limiting
- Response pagination

## 📋 Requirements

- PHP 8.2 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Composer
- Node.js & NPM (for asset compilation)

## 🔧 Installation

### 1. Clone the Repository

```bash
git clone https://github.com/Abdullahalkafi/ecommerce-api.git
cd ecommerce-api
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Environment Configuration

```bash
cp .env.example .env
```

Edit `.env` and configure:

```env
# Application
APP_NAME="E-Commerce Order Management API"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ecommerce_api
DB_USERNAME=root
DB_PASSWORD=your_password

# JWT Authentication
JWT_SECRET=your-super-secret-jwt-key-change-in-production
JWT_TTL=15
JWT_REFRESH_TTL=10080

# Queue
QUEUE_CONNECTION=database

# Mail (for notifications)
MAIL_MAILER=smtp
MAIL_HOST=mailhog
MAIL_PORT=1025
MAIL_FROM_ADDRESS="noreply@ecommerce-api.com"
```

### 4. Generate Application Key

```bash
php artisan key:generate
```

### 5. Run Migrations

```bash
php artisan migrate
```

### 6. Seed Database (Optional)

```bash
php artisan db:seed
```

This creates:
- 1 Admin user (admin@example.com / password)
- 5 Vendor users
- 20 Customer users
- 50 Products with variants and inventory

### 7. Start the Development Server

```bash
php artisan serve
```

API will be available at: `http://localhost:8000`

### 8. Run Queue Worker (Required for async jobs)

In a separate terminal:

```bash
php artisan queue:work
```

## 🔐 Authentication

### Register a New User

```bash
POST /api/v1/auth/register
Content-Type: application/json

{
  "name": "John Doe",
  "email": "john@example.com",
  "password": "password123",
  "password_confirmation": "password123",
  "role": "customer"
}
```

### Login

```bash
POST /api/v1/auth/login
Content-Type: application/json

{
  "email": "john@example.com",
  "password": "password123"
}
```

Response:
```json
{
  "message": "Login successful",
  "user": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "customer"
  },
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc...",
  "refresh_token": "abc123...",
  "token_type": "Bearer",
  "expires_in": 900
}
```

### Refresh Access Token

```bash
POST /api/v1/auth/refresh
Content-Type: application/json

{
  "refresh_token": "your-refresh-token"
}
```

### Using Access Token

Include the access token in all subsequent requests:

```bash
Authorization: Bearer {access_token}
```

## 📚 API Endpoints

### Authentication
- `POST /api/v1/auth/register` - Register new user
- `POST /api/v1/auth/login` - Login
- `POST /api/v1/auth/refresh` - Refresh access token
- `POST /api/v1/auth/logout` - Logout
- `GET /api/v1/auth/me` - Get authenticated user

### Products
- `GET /api/v1/products` - List all products (paginated)
- `POST /api/v1/products` - Create product (Vendor/Admin)
- `GET /api/v1/products/{id}` - Get product details
- `PUT /api/v1/products/{id}` - Update product (Vendor/Admin)
- `DELETE /api/v1/products/{id}` - Delete product (Vendor/Admin)
- `GET /api/v1/products/search?q={query}` - Search products
- `POST /api/v1/products/bulk-import` - Bulk import via CSV (Vendor/Admin)

### Inventory
- `GET /api/v1/inventory/{variantId}` - Get inventory details (Vendor/Admin)
- `PUT /api/v1/inventory/{variantId}` - Update inventory (Vendor/Admin)

### Orders
- `GET /api/v1/orders` - List orders (filtered by role)
- `POST /api/v1/orders` - Create new order
- `GET /api/v1/orders/{id}` - Get order details
- `PUT /api/v1/orders/{id}/status` - Update order status (Admin/Vendor)
- `DELETE /api/v1/orders/{id}` - Cancel order
- `GET /api/v1/orders/{id}/invoice` - Download invoice PDF

## 📖 API Usage Examples

### Create a Product

```bash
POST /api/v1/products
Authorization: Bearer {token}
Content-Type: application/json

{
  "name": "Wireless Mouse",
  "description": "Ergonomic wireless mouse with 2.4GHz connectivity",
  "base_price": 29.99,
  "variants": [
    {
      "sku": "WM-001-BLK",
      "name": "Black",
      "price": 29.99,
      "quantity": 100,
      "low_stock_threshold": 20,
      "attributes": {
        "color": "Black"
      }
    },
    {
      "sku": "WM-001-WHT",
      "name": "White",
      "price": 29.99,
      "quantity": 75,
      "low_stock_threshold": 20,
      "attributes": {
        "color": "White"
      }
    }
  ]
}
```

### Create an Order

```bash
POST /api/v1/orders
Authorization: Bearer {token}
Content-Type: application/json

{
  "items": [
    {
      "variant_id": 1,
      "quantity": 2
    },
    {
      "variant_id": 3,
      "quantity": 1
    }
  ],
  "notes": "Please deliver between 9 AM - 5 PM"
}
```

### Update Order Status

```bash
PUT /api/v1/orders/1/status
Authorization: Bearer {token}
Content-Type: application/json

{
  "status": "shipped",
  "notes": "Order shipped via FedEx. Tracking: 123456789"
}
```

### Bulk Import Products (CSV)

CSV Format:
```csv
name,description,sku,price,quantity,low_stock_threshold
Product 1,Description 1,SKU-001,99.99,100,10
Product 2,Description 2,SKU-002,149.99,50,5
```

```bash
POST /api/v1/products/bulk-import
Authorization: Bearer {token}
Content-Type: multipart/form-data

file: @products.csv
```

## 🧪 Testing

### Run All Tests

```bash
php artisan test
```

Or with PHPUnit:

```bash
vendor/bin/phpunit
```

### Run Specific Test Suite

```bash
# Feature tests only
php artisan test --testsuite=Feature

# Unit tests only
php artisan test --testsuite=Unit
```

### Run with Coverage

```bash
php artisan test --coverage
```

### Test Structure

```
tests/
├── Feature/
│   ├── Api/V1/
│   │   ├── Auth/
│   │   │   └── AuthenticationTest.php
│   │   ├── Product/
│   │   │   └── ProductCrudTest.php
│   │   └── Order/
│   │       └── OrderManagementTest.php
└── Unit/
    └── Services/
        ├── OrderServiceTest.php
        └── InventoryServiceTest.php
```

## 🏗️ Architecture

### Design Patterns

**Repository Pattern**: Data access abstraction
- `app/Repositories/`
- Provides clean interface for data operations
- Easy to swap data sources

**Service Layer**: Business logic encapsulation
- `app/Services/`
- Handles complex business operations
- Coordinates between repositories

**Action Pattern**: Single-responsibility commands
- `app/Actions/`
- Focused, testable operations
- Easy to understand and maintain

**Event-Driven**: Decoupled system components
- `app/Events/` & `app/Listeners/`
- Async processing via queue jobs
- Easy to add new features

### Database Schema

```
users
├── products (vendor_id FK)
│   └── product_variants
│       ├── inventory
│       └── order_items
└── orders
    ├── order_items
    └── order_status_histories
```

### Database Sharding Strategy

The application is designed to support horizontal sharding for scalability:

**Sharding Approach**: Range-based partitioning

**Orders Table**:
- Shard by `user_id` in ranges
- Example: Shard 1 (user_id 1-1M), Shard 2 (user_id 1M-2M)

**Products Table**:
- Shard by `vendor_id` in ranges
- Similar range-based approach

**Implementation**:
1. Configure multiple database connections in `config/database.php`
2. Create `ShardResolver` service to determine shard based on ID
3. Modify repositories to use appropriate connection

**Benefits**:
- Horizontal scalability
- Improved query performance
- Isolated data for different user segments

**Configuration Example**:
```php
// config/database.php
'connections' => [
    'orders_shard_1' => [
        'driver' => 'mysql',
        'host' => env('DB_SHARD_1_HOST'),
        'database' => env('DB_SHARD_1_DATABASE'),
        // ...
    ],
    'orders_shard_2' => [
        'driver' => 'mysql',
        'host' => env('DB_SHARD_2_HOST'),
        'database' => env('DB_SHARD_2_DATABASE'),
        // ...
    ],
]
```

## ⚡ Performance Optimizations

### Query Optimization
- Eager loading relationships to prevent N+1 queries
- Database indexing on frequently queried fields
- Select only required columns

### Caching Strategy
- Product catalog: 1 hour TTL
- Search results: 15 minutes TTL
- Inventory: 5 minutes TTL (frequently updated)
- User sessions: Redis recommended

### Database Indexing

```sql
-- Products
INDEX idx_products_vendor_status ON products(vendor_id, status);
INDEX idx_products_slug ON products(slug);
FULLTEXT INDEX ft_products_search ON products(name, description);

-- Orders
INDEX idx_orders_user_status ON orders(user_id, status, created_at);
INDEX idx_orders_number ON orders(order_number);

-- Inventory
INDEX idx_inventory_variant ON inventory(product_variant_id);
```

## 🔒 Security Features

- JWT token-based authentication
- Password hashing with bcrypt
- Role-based access control (RBAC)
- Input validation on all endpoints
- SQL injection prevention (Eloquent ORM)
- CORS configuration
- API rate limiting (60 requests/minute)
- Protected routes with middleware

## 📧 Email Notifications

Emails are sent for the following events:
- Order confirmation
- Order status updates
- Order cancellation
- Low stock alerts (to vendors/admins)

Configure mail settings in `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
```

## 🐛 Troubleshooting

### Queue Jobs Not Processing

```bash
# Make sure queue worker is running
php artisan queue:work

# Check failed jobs
php artisan queue:failed

# Retry failed jobs
php artisan queue:retry all
```

### JWT Token Issues

```bash
# Regenerate JWT secret
# Update JWT_SECRET in .env file
php artisan config:clear
```

### Database Connection Errors

```bash
# Clear config cache
php artisan config:clear

# Verify database credentials in .env
# Test connection
php artisan migrate:status
```

## 📝 Developer Information

**Name**: Abdullah Al Kafi  
**Email**: alkafi000@gmail.com  
**GitHub**: [https://github.com/alkafi723](https://github.com/alkafi723)  

## 📄 License

This project is developed as an assignment for [Company Name].

## 🙏 Acknowledgments

- Laravel Framework
- Firebase PHP-JWT
- DomPDF for invoice generation

---

**Built with ❤️ using Laravel 10 & PHP 8.2**