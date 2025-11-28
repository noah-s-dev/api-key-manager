# 🔑 API Key Manager CMS

A comprehensive, secure API Key Management System built with modern web technologies. This system allows developers and administrators to generate, manage, and revoke API keys securely with fine-grained permissions, access logging, and a responsive web interface.

## 🚀 Technologies Used

- **Backend**: PHP 7.4+ with modern OOP practices
- **Database**: MySQL 5.7+ with optimized queries and views
- **Frontend**: HTML5, CSS3 with CSS Grid and Flexbox
- **JavaScript**: Vanilla JavaScript with modern ES6+ features
- **Styling**: Custom CSS with CSS Variables and modern design principles
- **Security**: CSRF protection, rate limiting, secure password hashing
- **Web Server**: Apache 2.4+ with .htaccess configuration
- **Responsive Design**: Mobile-first approach with modern UI/UX

## 📋 Project Overview

The API Key Manager CMS is a robust, production-ready system designed for organizations that need to manage API access across multiple services and users. It provides a secure, scalable solution for generating, distributing, and monitoring API keys with comprehensive access controls and detailed logging.

**Key Benefits:**
- **Centralized Management**: Single dashboard for all API key operations
- **Security First**: Industry-standard security practices and encryption
- **Scalable Architecture**: Built to handle growing user bases and key volumes
- **Comprehensive Logging**: Full audit trail for compliance and debugging
- **Modern Interface**: Clean, responsive design that works on all devices

## ✨ Key Features

### 🔐 Security Features
- **Secure Authentication**: Multi-factor login with rate limiting
- **Password Security**: Strong password requirements with secure hashing
- **CSRF Protection**: Cross-Site Request Forgery protection on all forms
- **Input Validation**: Comprehensive server-side validation and sanitization
- **Secure Headers**: Security headers via .htaccess configuration
- **API Key Encryption**: Secure storage using SHA-256 hashing

### 🔑 API Key Management
- **Key Generation**: Cryptographically secure random key generation
- **Scope Control**: Fine-grained permission system (read, write, delete, admin, analytics)
- **Expiration Management**: Configurable key expiration dates
- **Key Revocation**: Instant key deactivation and regeneration
- **Usage Tracking**: Comprehensive monitoring of key usage patterns

### 📊 Access Logging & Analytics
- **Real-time Logging**: Every API request is logged with detailed metadata
- **Usage Analytics**: Dashboard with key performance indicators
- **Export Capabilities**: Download logs in various formats
- **Retention Policies**: Configurable log retention periods
- **Performance Metrics**: Response times, success rates, and error tracking

### 🎨 User Interface
- **Responsive Design**: Mobile-first approach with modern CSS
- **Intuitive Dashboard**: Clean, organized interface for all operations
- **Real-time Updates**: Live data updates without page refreshes
- **Accessibility**: WCAG compliant design principles
- **Cross-browser Support**: Works on all modern browsers

## 👥 User Roles

### **Administrator**
- Full system access and configuration
- User management and role assignment
- System-wide analytics and reporting
- Database maintenance and backups
- Security policy configuration

### **Manager**
- Team member management
- API key oversight and approval
- Usage analytics and reporting
- Policy enforcement and compliance

### **Developer**
- API key creation and management
- Usage monitoring and optimization
- Integration testing and validation
- Documentation and API exploration

### **User**
- Basic API key management
- Personal usage tracking
- Profile management
- Limited system access

## 🏗️ Project Structure

```
api-key-manager/
├── 📁 config/           # Configuration files
│   ├── config.php       # Main application settings
│   └── database.php     # Database configuration
├── 📁 includes/         # Core PHP classes and functions
│   ├── User.php         # User management class
│   ├── APIKey.php       # API key operations
│   ├── AccessLog.php    # Logging functionality
│   └── auth.php         # Authentication helpers
├── 📁 public/           # Web-accessible files
│   ├── index.php        # Main entry point
│   ├── login.php        # User authentication
│   ├── dashboard.php    # Main dashboard
│   ├── keys.php         # Key management interface
│   ├── api.php          # REST API endpoints
│   └── .htaccess        # Apache configuration
├── 📁 templates/        # HTML templates
│   └── base.php         # Base template with navigation
├── 📁 assets/           # Static assets
│   ├── css/             # Stylesheets
│   ├── js/              # JavaScript files
│   └── images/          # Images and icons
├── 📁 sql/              # Database files
    └── setup.sql        # Database schema
```

## ⚙️ Setup Instructions

### Prerequisites
- **PHP**: 7.4 or higher (8.0+ recommended)
- **MySQL**: 5.7 or higher (8.0+ recommended)
- **Web Server**: Apache 2.4+ or Nginx 1.18+
- **Extensions**: PDO, PDO_MySQL, OpenSSL, JSON

### 1. Download and Extract
```bash
# Clone or download the project
git clone https://github.com/noah-s-dev/api-key-manager.git
cd api-key-manager

# Or extract from ZIP
unzip api-key-manager.zip
cd api-key-manager
```

### 2. Database Setup
```bash
# Create database and user
mysql -u root -p
```

```sql
CREATE DATABASE api_key_manager;
CREATE USER 'api_manager'@'localhost' IDENTIFIED BY 'your_secure_password';
GRANT ALL PRIVILEGES ON api_key_manager.* TO 'api_manager'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

```bash
# Import database schema
mysql -u api_manager -p api_key_manager < sql/setup.sql
```

### 3. Configuration
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'api_key_manager');
define('DB_USER', 'api_manager');
define('DB_PASS', 'your_secure_password');
```

Update `config/config.php` (if needed):
```php
// APP_URL is automatically detected from the server configuration
// It will use http://localhost/api-key-manager for local development
// Port numbers (like :8080) are automatically stripped for clean URLs
define('SESSION_LIFETIME', 3600);
define('API_KEY_EXPIRY_DAYS', 365);
```

**Note:** The application automatically detects the base URL from your server configuration. For local development, it will use `http://localhost/api-key-manager` (or your project folder name). Port numbers are automatically removed to ensure clean URLs.

## 📖 Usage

### User Management
- **Registration**: Secure user registration with validation
- **Authentication**: Multi-factor login with rate limiting
- **Profile Management**: Update personal information and preferences
- **Password Security**: Strong password requirements and secure storage

### API Key Operations
1. **Create Keys**: Generate new API keys with specific permissions
2. **Manage Scopes**: Assign read, write, delete, admin, or analytics access
3. **Set Expiration**: Configure key lifetime for security
4. **Monitor Usage**: Track key performance and access patterns
5. **Revoke/Regenerate**: Instant key management and rotation

### Access Control
- **Permission-based Access**: Granular control over API endpoints
- **Scope Validation**: Automatic permission checking on all requests
- **Role-based Security**: Different access levels for different user types
- **Audit Logging**: Complete trail of all system activities


## 🎯 Intended Use

### **Perfect For:**
- **SaaS Applications**: Manage API access for multiple clients
- **Internal Tools**: Control access to company APIs and services
- **Developer Platforms**: Provide API keys to third-party developers
- **Microservices**: Centralized key management across service architecture
- **Compliance Requirements**: Meet audit and security standards

### **Use Cases:**
- **E-commerce APIs**: Manage access to product and order APIs
- **Financial Services**: Control access to payment and banking APIs
- **Content Management**: Manage API access for content delivery
- **IoT Applications**: Control device and sensor API access
- **Mobile Apps**: Manage API keys for mobile application backends

### **Business Benefits:**
- **Security**: Reduce risk of unauthorized API access
- **Compliance**: Meet industry security standards and regulations
- **Scalability**: Handle growing user bases and API volumes
- **Monitoring**: Real-time visibility into API usage patterns
- **Cost Control**: Track and optimize API usage and costs

## 📄 License

**License for RiverTheme**

[RiverTheme.com](https://RiverTheme.com) makes this project available for demo, instructional, and personal use. You can ask for or buy a license from [RiverTheme.com](https://RiverTheme.com) if you want a pro website, sophisticated features, or expert setup and assistance. A Pro license is needed for production deployments, customizations, and commercial use.

**Disclaimer**

The free version is offered "as is" with no warranty and might not function on all devices or browsers. It might also have some coding or security flaws. For additional information or to get a Pro license, please get in touch with [RiverTheme.com](https://RiverTheme.com).

---
