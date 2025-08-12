# Auto Spare Parts - PHP Web Application

A comprehensive web-based auto spare parts marketplace with role-based dashboards, advanced search, recommendation system, and Esewa payment integration.

## Features

### 🔐 Authentication & User Management
- **Login/Registration System** with role-based access
- **Forgot Password** functionality with email reset
- **Three User Roles**: Admin, Seller, Customer
- **Profile Management** for all user types

### 🏠 Admin Dashboard
- **User Management**: Create and manage sellers and customers
- **Product Approval System**: Review and approve/reject seller products
- **Order Tracking**: Monitor all orders across the platform
- **Message Monitoring**: View all customer-seller conversations
- **Analytics**: View total orders, revenue, users, and pending approvals
- **Category Management**: Manage product categories

### 🏪 Seller Dashboard
- **Product Management**: Create, edit, and delete products
- **Order Management**: Track and manage incoming orders
- **Customer Communication**: Real-time chat with customers
- **Message Notifications**: Unread message indicators
- **Wallet System**: Manage earnings and transactions
- **Shipping Options**: Configure shipping methods
- **Profile Management**: Update seller information

### 👤 Customer Dashboard
- **Product Browsing**: Search and filter auto parts
- **Order Tracking**: View order history and status
- **Wallet System**: Manage account balance
- **Seller Communication**: Contact sellers directly via chat
- **Real-time Messaging**: Instant communication with sellers
- **Recommendations**: Personalized product suggestions

### 🔍 Advanced Search & Recommendations
- **Content-Based Filtering**: Based on user preferences and search history
- **Collaborative Filtering**: User behavior analysis
- **Real-time Search**: Instant search suggestions
- **Category Filtering**: Browse by auto part categories
- **Smart Recommendations**: AI-powered product suggestions

### 💬 Real-time Chat System
- **Customer-Seller Communication**: Direct messaging between users
- **Real-time Updates**: Instant message delivery and notifications
- **Message History**: Complete conversation tracking
- **Unread Indicators**: Visual notifications for new messages
- **Admin Monitoring**: View all conversations for support

### 💳 Payment Integration
- **Esewa Payment Gateway**: Secure online payments
- **Wallet System**: Internal balance management
- **Transaction History**: Complete payment tracking
- **Multiple Payment Methods**: Support for various payment options

### 🎨 Modern UI/UX
- **Responsive Design**: Works on all devices
- **Bootstrap 5**: Modern, clean interface
- **Font Awesome Icons**: Professional iconography
- **Custom CSS**: Beautiful gradients and animations
- **Interactive Elements**: Hover effects and transitions

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: HTML5, CSS3, JavaScript (ES6+)
- **Framework**: Bootstrap 5.3.0
- **Icons**: Font Awesome 6.0.0
- **Payment**: Esewa Integration

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (optional)

### Setup Instructions

1. **Clone the Repository**
   ```bash
   git clone https://github.com/yourusername/auto-spare-parts.git
   cd auto-spare-parts
   ```

2. **Database Configuration**
   - Create a MySQL database named `auto_spare_parts`
   - Update database credentials in `config/database.php`:
     ```php
     define('DB_HOST', 'localhost');
     define('DB_USER', 'your_username');
     define('DB_PASS', 'your_password');
     define('DB_NAME', 'auto_spare_parts');
     ```

3. **Web Server Configuration**
   - Point your web server to the project directory
   - Ensure PHP has write permissions for uploads

4. **Initial Setup**
   - Access the application in your browser
   - The database tables will be created automatically
   - Default admin account will be created:
     - Username: `admin`
     - Email: `admin@autospareparts.com`
     - Password: `admin123`

5. **Email Configuration** (Optional)
   - Configure SMTP settings in `includes/functions.php`
   - Update the `sendEmail()` function for production use

## Database Schema

### Core Tables
- **users**: User accounts and profiles
- **categories**: Product categories
- **products**: Product listings
- **orders**: Order management
- **order_items**: Order line items
- **wallets**: User wallet balances
- **wallet_transactions**: Transaction history
- **reviews**: Product reviews and ratings
- **messages**: User communication
- **search_history**: Search analytics
- **user_preferences**: Recommendation data

## File Structure

```
auto-spare-parts/
├── admin/                 # Admin dashboard files
├── seller/               # Seller dashboard files
├── customer/             # Customer dashboard files
├── assets/               # Static assets
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript files
│   └── images/          # Images and icons
├── config/               # Configuration files
├── includes/             # PHP functions and utilities
├── ajax/                 # AJAX handlers
├── index.php            # Home page
├── login.php            # Login page
├── register.php         # Registration page
├── products.php         # Product listing
├── logout.php           # Logout handler
└── README.md           # This file
```

## Usage

### Admin Access
1. Login with admin credentials
2. Access admin dashboard at `/admin/dashboard.php`
3. Manage users, approve products, view analytics

### Seller Registration
1. Register as a seller
2. Add products (requires admin approval)
3. Manage orders and wallet

### Customer Features
1. Register as a customer
2. Browse products with advanced search
3. Place orders with Esewa payment
4. Track orders and manage wallet

## Recommendation System

The application implements multiple recommendation algorithms:

### Content-Based Filtering
- Analyzes user search history
- Tracks category preferences
- Suggests similar products

### Collaborative Filtering
- User behavior analysis
- Purchase pattern recognition
- Cross-user recommendations

### Search Analytics
- Stores search queries
- Tracks product views
- Builds user preference profiles

## Payment Integration

### Esewa Setup
1. Register for Esewa merchant account
2. Update merchant credentials in JavaScript
3. Configure success/failure URLs
4. Test payment flow

### Wallet System
- Internal balance management
- Transaction history
- Secure fund transfers

## Security Features

- **Password Hashing**: Bcrypt encryption
- **SQL Injection Prevention**: Prepared statements
- **XSS Protection**: Input sanitization
- **CSRF Protection**: Form tokens
- **Session Management**: Secure session handling

## Customization

### Styling
- Modify `assets/css/style.css` for custom styling
- Update color variables in CSS root
- Customize Bootstrap components

### Functionality
- Add new features in respective dashboard folders
- Extend recommendation algorithms
- Integrate additional payment gateways

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Verify database credentials
   - Ensure MySQL service is running
   - Check database permissions

2. **Upload Issues**
   - Verify PHP upload settings
   - Check directory permissions
   - Update `php.ini` if needed

3. **Email Not Working**
   - Configure SMTP settings
   - Check server email configuration
   - Test with local mail server

### Performance Optimization

1. **Database Indexing**
   - Add indexes on frequently queried columns
   - Optimize slow queries
   - Use database caching

2. **Caching**
   - Implement Redis/Memcached
   - Cache product listings
   - Optimize image loading

## Contributing

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Support

For support and questions:
- Email: support@autospareparts.com
- Documentation: [Wiki Link]
- Issues: [GitHub Issues]

## Changelog

### Version 1.0.0
- Initial release
- Complete role-based system
- Advanced search and recommendations
- Esewa payment integration
- Modern responsive design

---

**Note**: This is a production-ready application with comprehensive features for auto spare parts marketplace. Ensure proper testing before deployment to production environment. 