# Cavite Auto DSS - Quick Start Guide

## 🚀 Getting Started

### Prerequisites
- XAMPP (Apache, MySQL, PHP)
- Modern web browser
- Basic understanding of auto parts/services

---

## ⚙️ Installation Steps

### 1. Setup Database
```bash
# Open phpMyAdmin: http://localhost/phpmyadmin
# Create new database: cavite_auto_dss
# Import database/database/cavite_autos_dss.sql file
```

### 2. Configure Database Connection
```bash
# Check config/db.php
# Verify credentials:
# Host: localhost
# User: root
# Password: (empty)
# Database: cavite_auto_dss
```

### 3. Access Application
```
URL: http://localhost/Cavite_Auto_Supplies_Services_DSS/
```

---

## 🔐 Default Login Credentials

### Admin Account:
```
Email: admin@caviteauto.com
Password: admin123
Role: Admin (Full Access)
```

### Manager Account:
```
Email: manager@caviteauto.com
Password: (Set after first login)
Role: Manager
```

### Staff Account:
```
Email: staff@caviteauto.com
Password: (Set after first login)
Role: Staff (Limited Access)
```

---

## 📋 Features Overview

### 1. **Dashboard**
- View system statistics
- Access quick actions
- Toggle dark mode
- Search across system

### 2. **Inventory Management** (`📦 Inventory`)
- View/Add/Edit/Delete supplies
- Track stock levels
- Set minimum stock alerts
- View inventory value

### 3. **Services** (`🔧 Services`)
- Manage service types
- Set pricing
- Track service history
- Monitor pending services

### 4. **Suppliers** (`📦 Supplier Management`)
- Add supplier contacts
- Track payment terms
- Manage supplier information
- Link suppliers to inventory

### 5. **Shop Locations** (`🏪 Shop Locations`)
- All shops filtered for Cavite only
- Add new shop branches
- View shop details
- Location-based information

### 6. **Direct Ordering** (`📈 Direct Ordering`)
- Decision support system
- View reports
- Analytics dashboard

---

## 🎨 UI Features

### Dark Mode
- Click moon icon (🌙) in top right
- Automatically saved to browser
- Works on all pages

### Search
- Type in search bar (minimum 2 characters)
- Searches: Supplies, Services, Shops
- Click result to navigate

### Notifications (Toast)
- Success: Green notification
- Error: Red notification
- Warning: Yellow notification
- Info: Blue notification
- Auto-dismiss after 4 seconds

---

## 👤 User Roles & Permissions

### Admin
- ✅ Full system access
- ✅ Manage all users
- ✅ View audit logs
- ✅ Manage suppliers
- ✅ View all reports

### Manager
- ✅ Dashboard access
- ✅ Manage supplies & services
- ✅ Manage shops
- ✅ View reports
- ✅ Create orders

### Staff
- ✅ Dashboard access (read-only)
- ✅ View supplies & services
- ✅ Create orders
- ✅ View customers

---

## 📊 Key Modules

### Supplies/Inventory
**Path**: `/modules/supplies/supplies.php`
- Add new parts
- Track quantities
- Set minimum stock levels
- Link to suppliers
- View inventory value

### Services
**Path**: `/modules/services/services.php`
- Create service entries
- Set pricing
- Track service history
- Monitor status (Pending/Completed)

### Suppliers
**Path**: `/modules/suppliers/suppliers.php`
- Add supplier information
- Track contact details
- Set payment terms
- Manage supply chain

### Shops
**Path**: `/modules/shops/shops.php`
- View Cavite locations only
- Add branch information
- Contact details
- Operating hours

---

## 🔍 Search Functionality

### How to Search
1. Click search bar at top
2. Type keyword (2+ characters)
3. Results appear in dropdown
4. Click result to navigate

### Search Coverage
- **Supplies**: Part name, category, SKU
- **Services**: Service type, description
- **Shops**: Shop name, location, city

---

## 📱 Mobile Responsiveness

The system works on all devices:
- ✅ Desktop (1920px+)
- ✅ Tablet (768px - 1024px)
- ✅ Mobile (320px - 767px)

### Mobile Features
- Responsive sidebar
- Optimized buttons
- Mobile-friendly modals
- Vertical layout on mobile

---

## 🔒 Security Features

### Password Protection
- Passwords hashed with bcrypt
- Minimum requirements enforced
- Secure storage in database

### Session Security
- 60-minute timeout
- IP address verification
- Session regeneration on login
- HTTPOnly cookies

### Data Protection
- SQL injection prevention
- XSS attack prevention
- CSRF token protection
- Input validation & sanitization

### Audit Trail
- All actions logged
- User attribution
- IP address tracking
- Before/after values stored

---

## 📈 Dashboard Metrics

The dashboard displays:
- Total supplies in inventory
- Low stock items
- Total services available
- Pending services
- Completed services
- Inventory value (₱)

---

## 🛠️ Troubleshooting

### Cannot Login
- Verify email spelling
- Check CAPS LOCK
- Ensure user is marked "active"
- Clear browser cookies

### Search Not Working
- Ensure at least 2 characters typed
- Check internet connection
- Verify API permissions

### Dark Mode Not Saving
- Enable LocalStorage in browser
- Check browser privacy settings
- Clear cache and try again

### Database Connection Error
- Verify MySQL is running
- Check XAMPP services
- Verify database credentials in config/db.php
- Check database exists

---

## 📞 Contact & Support

For technical support:
1. Check error messages carefully
2. Review database/database/cavite_autos_dss.sql for the current schema snapshot
3. Verify file permissions
4. Test with different browser

---

## 🔄 Regular Maintenance

### Daily
- Check low stock alerts
- Review pending services

### Weekly
- Check audit logs
- Review system performance

### Monthly
- Backup database
- Update supplier information
- Review inventory trends

---

## ✨ Tips & Tricks

1. **Quick Navigation**: Use search for faster navigation
2. **Dark Mode**: Toggle for eye comfort
3. **Notifications**: Watch for toast alerts
4. **Mobile**: Use responsive design for on-the-go access
5. **Security**: Never share credentials
6. **Logging Out**: Always logout when done

---

## 📚 API Endpoints

### Search API
```
GET /api/search.php?q=query&type=all
```
Returns JSON with results

---

## 🎯 Best Practices

1. **Always logout** when finished
2. **Don't share** login credentials
3. **Report issues** immediately
4. **Keep data updated** regularly
5. **Use descriptive names** for inventory
6. **Set realistic minimum stock** levels
7. **Review audit logs** periodically

---

**Version**: 2.0  
**Last Updated**: January 29, 2026  
**Status**: Production Ready
