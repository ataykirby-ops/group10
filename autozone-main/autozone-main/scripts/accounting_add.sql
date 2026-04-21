CREATE TABLE IF NOT EXISTS invoices(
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

CREATE TABLE IF NOT EXISTS invoice_items(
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

CREATE TABLE IF NOT EXISTS payments(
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

CREATE TABLE IF NOT EXISTS journal_entries(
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
