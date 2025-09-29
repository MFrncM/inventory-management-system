# Corporate Inventory Management System

A modern, professional inventory management system built with PHP, MySQL, and Bootstrap 5. Features advanced DataTables integration, comprehensive notification system, and responsive design.

![Corporate Inventory System](https://img.shields.io/badge/PHP-8.0+-blue.svg)
![MySQL](https://img.shields.io/badge/MySQL-5.7+-orange.svg)
![Bootstrap](https://img.shields.io/badge/Bootstrap-5.3.0-purple.svg)
![DataTables](https://img.shields.io/badge/DataTables-1.13.7-green.svg)

## 🎯 Current Status: FULLY FEATURED INVENTORY SYSTEM

Complete inventory management system with authentication, DataTables integration, notification system, and professional UI/UX.

## 🌟 Features

### ✨ **Core Functionality**
- **User Management** - Complete authentication system with role-based access
- **Product Management** - Full CRUD operations for inventory items
- **Stock Tracking** - Monitor stock levels with low stock alerts
- **Dashboard** - Real-time overview of inventory statistics
- **Responsive Design** - Works perfectly on desktop, tablet, and mobile

### 🚀 **Advanced Features**
- **DataTables Integration** - Professional tables with search, sort, and pagination
- **Smart Notifications** - Toast notifications and "not available yet" system
- **Stock Movement Tracking** - Monitor all inventory changes with action buttons
- **Low Stock Alerts** - Automatic notifications for items running low
- **Professional UI/UX** - Modern, clean interface with smooth animations

### 🔧 **Technical Features**
- **Security** - CSRF protection, password hashing, SQL injection prevention
- **Session Management** - Secure user sessions with activity tracking
- **Database Design** - Normalized MySQL database structure
- **Clean Code** - Well-organized, documented codebase
- **Extensible** - Easy to add new features and functionality

## 🔧 **Technology Stack**

- **Backend:** PHP 8.0+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript (ES6+)
- **Framework:** Bootstrap 5.3.0
- **Libraries:** 
  - DataTables 1.13.7
  - Font Awesome 6.4.0
  - jQuery 3.7.1
- **Development:** WAMP/XAMPP/MAMP compatible

## 🎯 **Testing Pages**

The system includes comprehensive test pages to demonstrate all features:

- **`/test-notifications.php`** - Complete notification system demo
- **`/test-datatables.php`** - DataTables functionality showcase  
- **`/test-stock-movements.php`** - Stock movement actions demo

## 📁 File Structure

```
sample/
├── ajax/                    # AJAX endpoints
│   ├── check-session.php   # Session validation
│   ├── login.php           # Login processing
│   ├── logout.php          # Logout processing
│   └── register.php        # Registration processing
├── assets/
│   ├── css/
│   │   ├── corporate-auth.css    # Authentication styling
│   │   ├── inventory.css         # Main inventory system styles
│   │   └── datatables-custom.css # Custom DataTables styling
│   └── js/
│       ├── auth.js              # Authentication JavaScript
│       └── notifications.js      # Notification system
├── classes/
│   └── User.php              # User authentication class
├── config/
│   ├── config.php           # Application configuration
│   └── database.php         # Database connection
├── account-activity.php     # User activity log
├── admin-settings.php       # System administration settings
├── admin-users.php          # User management (admin only)
├── categories.php           # Product categories (placeholder)
├── change-password.php      # Password change form
├── dashboard.php            # Main dashboard with DataTables
├── edit-profile.php         # Profile editing
├── index.php               # Landing page
├── login.php               # Login form
├── logout.php              # Logout page
├── products.php            # Product management with DataTables
├── register.php            # Registration form
├── setup_clean.php         # Database setup script
├── suppliers.php           # Suppliers management (placeholder)
├── test-datatables.php     # DataTables functionality demo
├── test-notifications.php  # Notification system demo
└── test-stock-movements.php # Stock movements demo
```

## 🚀 Quick Start

1. **Setup Database:**
   ```
   Visit: http://localhost/sample/setup_clean.php
   ```

2. **Default Users Created:**
   - **Admin:** admin@company.com / admin123
   - **User:** user@company.com / user123

3. **Access System:**
   ```
   Visit: http://localhost/sample
   ```

## 🔑 Features Available

### ✅ Inventory Management
- Product catalog with SKU tracking
- Category management
- Supplier information
- Stock level monitoring
- Low stock alerts
- Stock movements tracking
- Corporate dashboard with statistics

### ✅ Authentication System
- User registration with validation
- Secure login with password hashing
- Session management
- Role-based access (admin/user)
- CSRF protection
- Rate limiting for login attempts

### ✅ Dashboard & Analytics
- Real-time inventory statistics
- Stock value calculations
- Low stock alerts
- Recent products overview
- Stock movement history
- Professional KPI cards

### ✅ Corporate Design
- Modern, responsive layout
- Professional color scheme
- Consistent typography
- Mobile-friendly interface
- Bootstrap-based components
- Font Awesome icons

## 🗄️ Database Schema

### Authentication Tables
- **`users`** - User accounts, roles, and authentication data
- **`user_sessions`** - Active session tracking
- **`login_attempts`** - Security monitoring and rate limiting

### Inventory Tables
- **`products`** - Product catalog with SKU, pricing, and stock info
- **`categories`** - Product categorization system
- **`suppliers`** - Supplier contact and business information
- **`stock_movements`** - Complete audit trail of stock changes

## 🛠️ Ready for Development

The system is now ready for you to build your inventory system or any other business application on top of this authentication foundation.

### Key Classes Available:
- **User.php** - Complete user management functionality
- **Clean database** - No inventory tables, ready for new schema
- **Secure foundation** - All security measures in place

## 🔐 Default Configuration

- **Database:** `inventory_system` (will be renamed for your project)
- **Session timeout:** 1 hour
- **Password requirements:** 8+ characters
- **Login attempts:** 5 max attempts, 15-minute lockout
- **Environment:** Development (DEBUG mode available)

---

**Next Steps:** Start building your inventory system or other application using this secure authentication foundation.