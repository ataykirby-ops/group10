
CREATE DATABASE cavite_auto_dss;
USE cavite_auto_dss;

CREATE TABLE users(
id INT AUTO_INCREMENT PRIMARY KEY,
email VARCHAR(100) UNIQUE NOT NULL,
password VARCHAR(255) NOT NULL,
full_name VARCHAR(100) NOT NULL,
role VARCHAR(50) NOT NULL DEFAULT 'staff',
status VARCHAR(20) NOT NULL DEFAULT 'active',
last_login TIMESTAMP NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
INDEX idx_email (email),
INDEX idx_role (role),
INDEX idx_status (status)
);

CREATE TABLE suppliers(
id INT AUTO_INCREMENT PRIMARY KEY,
supplier_name VARCHAR(255) NOT NULL,
contact_person VARCHAR(100),
email VARCHAR(100),
phone VARCHAR(20),
address TEXT,
city VARCHAR(100),
province VARCHAR(100),
payment_terms VARCHAR(100),
status VARCHAR(20) DEFAULT 'active',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
INDEX idx_status (status),
INDEX idx_city (city)
);

CREATE TABLE auto_supplies(
id INT AUTO_INCREMENT PRIMARY KEY,
part_name VARCHAR(100) NOT NULL,
description TEXT,
quantity INT NOT NULL DEFAULT 0,
min_stock INT NOT NULL DEFAULT 5,
max_stock INT,
unit_price DECIMAL(10,2) NOT NULL,
supplier_id INT,
category VARCHAR(50),
sku VARCHAR(50) UNIQUE,
status VARCHAR(20) DEFAULT 'active',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
created_by INT,
FOREIGN KEY(supplier_id) REFERENCES suppliers(id),
FOREIGN KEY(created_by) REFERENCES users(id),
INDEX idx_quantity (quantity),
INDEX idx_min_stock (min_stock),
INDEX idx_category (category),
INDEX idx_sku (sku)
);

CREATE TABLE auto_services(
id INT AUTO_INCREMENT PRIMARY KEY,
service_type VARCHAR(100) NOT NULL,
description TEXT,
price DECIMAL(10,2) NOT NULL,
status VARCHAR(50) NOT NULL DEFAULT 'available',
duration_minutes INT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
INDEX idx_status (status),
INDEX idx_price (price)
);

CREATE TABLE service_history(
id INT AUTO_INCREMENT PRIMARY KEY,
service_id INT NOT NULL,
shop_id INT,
customer_id INT,
service_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
technician VARCHAR(100),
customer_name VARCHAR(100),
vehicle_info VARCHAR(100),
status VARCHAR(20),
notes TEXT,
completed_at TIMESTAMP NULL,
created_by INT,
FOREIGN KEY(service_id) REFERENCES auto_services(id),
FOREIGN KEY(customer_id) REFERENCES customers(id),
FOREIGN KEY(created_by) REFERENCES users(id),
INDEX idx_service_date (service_date),
INDEX idx_status (status)
);

CREATE TABLE shops(
id INT AUTO_INCREMENT PRIMARY KEY,
shop_name VARCHAR(255) NOT NULL,
location VARCHAR(255),
address TEXT,
city VARCHAR(100) NOT NULL,
province VARCHAR(100) NOT NULL DEFAULT 'Cavite',
postal_code VARCHAR(10),
phone VARCHAR(20),
email VARCHAR(100),
latitude DECIMAL(10, 8),
longitude DECIMAL(11, 8),
operating_hours VARCHAR(100),
status VARCHAR(20) DEFAULT 'active',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
INDEX idx_province (province),
INDEX idx_city (city),
INDEX idx_status (status)
);

CREATE TABLE customers(
id INT AUTO_INCREMENT PRIMARY KEY,
customer_name VARCHAR(100) NOT NULL,
email VARCHAR(100),
phone VARCHAR(20),
address TEXT,
city VARCHAR(100),
shop_id INT,
customer_type VARCHAR(20),
total_orders INT DEFAULT 0,
total_spent DECIMAL(10,2) DEFAULT 0,
status VARCHAR(20) DEFAULT 'active',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
FOREIGN KEY(shop_id) REFERENCES shops(id),
INDEX idx_email (email),
INDEX idx_phone (phone),
INDEX idx_shop_id (shop_id)
);

CREATE TABLE orders(
id INT AUTO_INCREMENT PRIMARY KEY,
order_number VARCHAR(50) UNIQUE NOT NULL,
customer_id INT,
shop_id INT,
order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
delivery_date TIMESTAMP NULL,
total_amount DECIMAL(10,2) NOT NULL,
status VARCHAR(50) NOT NULL DEFAULT 'pending',
notes TEXT,
created_by INT,
FOREIGN KEY(customer_id) REFERENCES customers(id),
FOREIGN KEY(shop_id) REFERENCES shops(id),
FOREIGN KEY(created_by) REFERENCES users(id),
INDEX idx_order_date (order_date),
INDEX idx_status (status),
INDEX idx_order_number (order_number)
);

CREATE TABLE order_items(
id INT AUTO_INCREMENT PRIMARY KEY,
order_id INT NOT NULL,
supply_id INT NOT NULL,
quantity INT NOT NULL,
unit_price DECIMAL(10,2) NOT NULL,
subtotal DECIMAL(10,2) NOT NULL,
FOREIGN KEY(order_id) REFERENCES orders(id) ON DELETE CASCADE,
FOREIGN KEY(supply_id) REFERENCES auto_supplies(id),
INDEX idx_order_id (order_id)
);

CREATE TABLE kgcar_products(
id INT AUTO_INCREMENT PRIMARY KEY,
product_name VARCHAR(255),
category VARCHAR(100),
price DECIMAL(10,2),
kgcar_url VARCHAR(255),
stock_level INT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
INDEX idx_category (category)
);

CREATE TABLE inventory_transactions(
id INT AUTO_INCREMENT PRIMARY KEY,
supply_id INT NOT NULL,
transaction_type VARCHAR(50),
quantity_change INT,
reason VARCHAR(255),
reference_id INT,
old_quantity INT,
new_quantity INT,
created_by INT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY(supply_id) REFERENCES auto_supplies(id),
FOREIGN KEY(created_by) REFERENCES users(id),
INDEX idx_supply_id (supply_id),
INDEX idx_created_at (created_at)
);

CREATE TABLE audit_logs(
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
action VARCHAR(100) NOT NULL,
table_name VARCHAR(100),
record_id INT,
old_values JSON,
new_values JSON,
ip_address VARCHAR(45),
user_agent VARCHAR(255),
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY(user_id) REFERENCES users(id),
INDEX idx_user_id (user_id),
INDEX idx_created_at (created_at),
INDEX idx_action (action)
);

CREATE TABLE inventory_alerts(
id INT AUTO_INCREMENT PRIMARY KEY,
supply_id INT NOT NULL,
alert_type VARCHAR(50),
current_quantity INT,
threshold_quantity INT,
status VARCHAR(20) DEFAULT 'active',
resolved_at TIMESTAMP NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY(supply_id) REFERENCES auto_supplies(id),
INDEX idx_supply_id (supply_id),
INDEX idx_status (status)
);

-- HR tables
CREATE TABLE employee_leaves(
id INT AUTO_INCREMENT PRIMARY KEY,
employee_id INT NOT NULL,
leave_type VARCHAR(100),
start_date DATE NOT NULL,
end_date DATE NOT NULL,
status VARCHAR(20) DEFAULT 'pending',
reason TEXT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
INDEX idx_employee_id (employee_id),
INDEX idx_status (status)
);

CREATE TABLE attendance_records(
id INT AUTO_INCREMENT PRIMARY KEY,
employee_id INT NOT NULL,
check_in TIMESTAMP NULL,
check_out TIMESTAMP NULL,
work_date DATE,
notes TEXT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (employee_id) REFERENCES employees(id) ON DELETE CASCADE,
INDEX idx_employee_date (employee_id, work_date)
);

-- CRM tables
CREATE TABLE crm_leads(
id INT AUTO_INCREMENT PRIMARY KEY,
name VARCHAR(255) NOT NULL,
email VARCHAR(100),
phone VARCHAR(50),
source VARCHAR(100),
status VARCHAR(50) DEFAULT 'new',
assigned_to INT,
notes TEXT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
FOREIGN KEY (assigned_to) REFERENCES users(id),
INDEX idx_status (status),
INDEX idx_assigned (assigned_to)
);

CREATE TABLE crm_interactions(
id INT AUTO_INCREMENT PRIMARY KEY,
lead_id INT NOT NULL,
user_id INT,
interaction_type VARCHAR(50),
notes TEXT,
interaction_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (lead_id) REFERENCES crm_leads(id) ON DELETE CASCADE,
FOREIGN KEY (user_id) REFERENCES users(id),
INDEX idx_lead_id (lead_id)
);

-- Inventory: stock request workflow
CREATE TABLE supply_requests(
id INT AUTO_INCREMENT PRIMARY KEY,
supply_id INT NOT NULL,
quantity INT NOT NULL,
requested_by INT,
status VARCHAR(20) DEFAULT 'pending',
requested_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
reviewed_by INT,
reviewed_at TIMESTAMP NULL,
notes TEXT,
FOREIGN KEY (supply_id) REFERENCES auto_supplies(id),
FOREIGN KEY (requested_by) REFERENCES users(id),
FOREIGN KEY (reviewed_by) REFERENCES users(id),
INDEX idx_status (status),
INDEX idx_supply_id (supply_id)
);

-- Procurement: purchase orders
CREATE TABLE purchase_orders(
id INT AUTO_INCREMENT PRIMARY KEY,
order_number VARCHAR(100) UNIQUE NOT NULL,
supplier_id INT NOT NULL,
created_by INT,
status VARCHAR(50) DEFAULT 'draft',
total_amount DECIMAL(12,2) DEFAULT 0,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
approved_by INT,
approved_at TIMESTAMP NULL,
received_at TIMESTAMP NULL,
notes TEXT,
FOREIGN KEY (supplier_id) REFERENCES suppliers(id),
FOREIGN KEY (created_by) REFERENCES users(id),
FOREIGN KEY (approved_by) REFERENCES users(id),
INDEX idx_status (status),
INDEX idx_supplier (supplier_id)
);

CREATE TABLE purchase_order_items(
id INT AUTO_INCREMENT PRIMARY KEY,
purchase_order_id INT NOT NULL,
supply_id INT NOT NULL,
quantity INT NOT NULL,
unit_price DECIMAL(10,2) NOT NULL,
subtotal DECIMAL(12,2) NOT NULL,
FOREIGN KEY (purchase_order_id) REFERENCES purchase_orders(id) ON DELETE CASCADE,
FOREIGN KEY (supply_id) REFERENCES auto_supplies(id),
INDEX idx_po (purchase_order_id)
);

-- Accounting: invoices, payments, journal entries
CREATE TABLE invoices(
id INT AUTO_INCREMENT PRIMARY KEY,
invoice_number VARCHAR(100) UNIQUE NOT NULL,
customer_id INT,
created_by INT,
status VARCHAR(50) DEFAULT 'draft',
total_amount DECIMAL(12,2) DEFAULT 0,
due_date DATE NULL,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
paid_at TIMESTAMP NULL,
notes TEXT,
FOREIGN KEY (customer_id) REFERENCES customers(id),
FOREIGN KEY (created_by) REFERENCES users(id),
INDEX idx_status (status),
INDEX idx_customer (customer_id)
);

CREATE TABLE invoice_items(
id INT AUTO_INCREMENT PRIMARY KEY,
invoice_id INT NOT NULL,
supply_id INT,
description VARCHAR(255),
quantity INT NOT NULL,
unit_price DECIMAL(10,2) NOT NULL,
subtotal DECIMAL(12,2) NOT NULL,
FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE,
FOREIGN KEY (supply_id) REFERENCES auto_supplies(id),
INDEX idx_invoice (invoice_id)
);

CREATE TABLE payments(
id INT AUTO_INCREMENT PRIMARY KEY,
invoice_id INT NOT NULL,
amount DECIMAL(12,2) NOT NULL,
paid_by INT,
method VARCHAR(50),
reference VARCHAR(255),
paid_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (invoice_id) REFERENCES invoices(id),
FOREIGN KEY (paid_by) REFERENCES users(id),
INDEX idx_invoice (invoice_id)
);

CREATE TABLE journal_entries(
id INT AUTO_INCREMENT PRIMARY KEY,
entry_date DATE NOT NULL,
description VARCHAR(255),
debit_account VARCHAR(100),
credit_account VARCHAR(100),
amount DECIMAL(12,2) NOT NULL,
created_by INT,
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
FOREIGN KEY (created_by) REFERENCES users(id)
);

INSERT INTO users (email, password, full_name, role, status) VALUES
('admin@caviteauto.com', '$2y$10$YourHashedPasswordHere', 'Administrator', 'admin', 'active'),
('manager@caviteauto.com', '$2y$10$YourHashedPasswordHere', 'Manager', 'manager', 'active'),
('staff@caviteauto.com', '$2y$10$YourHashedPasswordHere', 'Staff Member', 'staff', 'active');

CREATE TABLE employees(
id INT AUTO_INCREMENT PRIMARY KEY,
user_id INT NOT NULL,
first_name VARCHAR(100) NOT NULL,
last_name VARCHAR(100) NOT NULL,
job_title VARCHAR(100),
role VARCHAR(50) NOT NULL DEFAULT 'staff',
work_schedule VARCHAR(255),
hire_date DATE NULL,
status VARCHAR(20) DEFAULT 'active',
created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
INDEX idx_role (role),
INDEX idx_status (status)
);

CREATE INDEX idx_supplies_min_stock ON auto_supplies(quantity, min_stock);
CREATE INDEX idx_orders_status_date ON orders(status, order_date);
CREATE INDEX idx_services_status_price ON auto_services(status, price);
