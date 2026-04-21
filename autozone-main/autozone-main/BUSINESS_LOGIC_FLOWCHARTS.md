# Business Logic Flowcharts - Auto Supplies & Services System

This document contains Mermaid flowchart diagrams focused specifically on the **business logic processes** in the Auto Supplies & Services system.

## 1. Booking Management Business Logic

### Booking Creation Process

```mermaid
graph TD
    A[Customer Booking Request] --> B[Validate Required Fields]
    B --> C{All Required Fields Present?}
    C -->|No| D[Return Validation Error]
    C -->|Yes| E[Validate Date/Time Format]
    E --> F{Valid Format?}
    F -->|No| G[Return Format Error]
    F -->|Yes| H[Check Service Availability]
    H --> I{Service Available?}
    I -->|No| J[Return Service Unavailable]
    I -->|Yes| K[Check for Duplicate Booking]
    K --> L{Duplicate Found?}
    L -->|Yes| M[Return Duplicate Booking ID]
    L -->|No| N[Check Time Slot Capacity]
    N --> O{Capacity Available?}
    O -->|No| P[Return Slot Full Error]
    O -->|Yes| Q[Create Booking Record]
    Q --> R[Calculate Estimated Cost]
    R --> S[Log Audit Entry]
    S --> T[Return Booking Success]
```

### Booking Status Management

```mermaid
graph TD
    A[Status Update Request] --> B{Request Type}
    B -->|Admin| C[Admin Status Update]
    B -->|Customer| D[Customer Status Update]
    
    C --> E[Validate Admin Permissions]
    E --> F{Has Admin Rights?}
    F -->|No| G[Return Forbidden]
    F -->|Yes| H[Check Transition Validity]
    
    D --> I[Validate Customer Ownership]
    I --> J{Owns Booking?}
    J -->|No| K[Return Not Found]
    J -->|Yes| L[Check Allowed Customer Statuses]
    L --> M{Status Allowed?}
    M -->|No| N[Return Invalid Status]
    M -->|Yes| H
    
    H --> O{Transition Valid?}
    O -->|No| P[Return Invalid Transition]
    O -->|Yes| Q[Update Booking Status]
    Q --> R{Status = Completed?}
    R -->|No| S[Return Updated Booking]
    R -->|Yes| T[Trigger Completion Workflow]
    
    T --> U[Create Service History Record]
    U --> V[Deduct Used Supplies]
    V --> W[Create Accounting Entry]
    W --> X[Return Updated Booking]
```

### Supply Deduction Workflow

```mermaid
graph TD
    A[Service Completed] --> B[Get Service Requirements]
    B --> C{Requirements Exist?}
    C -->|No| D[Skip Supply Deduction]
    C -->|Yes| E[For Each Required Supply]
    E --> F[Get Supply ID and Quantity]
    F --> G[Update Stock Quantity]
    G --> H[Log Supply Usage]
    H --> I[Create Inventory Transaction]
    I --> J{More Supplies?}
    J -->|Yes| E
    J -->|No| K[Check Low Stock Alerts]
    K --> L{Stock Below Threshold?}
    L -->|Yes| M[Send Low Stock Notification]
    L -->|No| N[Complete Supply Process]
```

## 2. Customer Management Business Logic

### Customer Authentication Process

```mermaid
graph TD
    A[Customer Login Request] --> B[Validate CSRF Token]
    B --> C{CSRF Valid?}
    C -->|No| D[Return CSRF Error]
    C -->|Yes| E[Validate Email/Password]
    E --> F{Input Valid?}
    F -->|No| G[Return Validation Error]
    F -->|Yes| H[Find Active Customer]
    H --> I{Customer Found?}
    I -->|No| J[Return Invalid Credentials]
    I -->|Yes| K[Verify Password]
    K --> L{Password Correct?}
    L -->|No| J
    L -->|Yes| M[Create Customer Session]
    M --> N[Update Last Login]
    N --> O[Set Remember Me Cookie?]
    O --> P{Remember Me?}
    P -->|Yes| Q[Set Email Cookie]
    P -->|No| R[Skip Cookie]
    Q --> S[Redirect to Dashboard]
    R --> S
```

### Customer Registration Process

```mermaid
graph TD
    A[Customer Registration] --> B[Validate Required Fields]
    B --> C{All Fields Valid?}
    C -->|No| D[Return Validation Errors]
    C -->|Yes| E[Check Email Uniqueness]
    E --> F{Email Available?}
    F -->|No| G[Return Email Exists Error]
    F -->|Yes| H[Hash Password]
    H --> I[Create Customer Record]
    I --> J{Creation Successful?}
    J -->|No| K[Return Creation Error]
    J -->|Yes| L[Send Welcome Email]
    L --> M[Create Customer Session]
    M --> N[Redirect to Dashboard]
```

## 3. Order Processing Business Logic

### Order Creation Workflow

```mermaid
graph TD
    A[Cart Checkout Request] --> B[Validate Cart Items]
    B --> C{Cart Valid?}
    C -->|No| D[Return Cart Error]
    C -->|Yes| E[Calculate Total Amount]
    E --> F[Apply Discounts/Promotions]
    F --> G[Calculate Final Total]
    G --> H[Validate Customer Information]
    H --> I{Customer Valid?}
    I -->|No| J[Return Customer Error]
    I -->|Yes| K[Create Order Record]
    K --> L[Create Order Items]
    L --> M[Update Inventory]
    M --> N[Process Payment]
    N --> O{Payment Successful?}
    O -->|No| P[Cancel Order]
    O -->|Yes| Q[Send Order Confirmation]
    Q --> R[Clear Cart]
    R --> S[Return Order Success]
```

### Order Status Management

```mermaid
graph TD
    A[Order Status Update] --> B[Validate Order Access]
    B --> C{Has Access?}
    C -->|No| D[Return Forbidden]
    C -->|Yes| E[Check Current Status]
    E --> F{Status Transition Valid?}
    F -->|No| G[Return Invalid Transition]
    F -->|Yes| H[Update Order Status]
    H --> I{New Status = Shipped?}
    I -->|No| J[Return Updated Order]
    I -->|Yes| K[Generate Tracking Number]
    K --> L[Send Shipping Notification]
    L --> M[Update Estimated Delivery]
    M --> N[Return Updated Order]
```

## 4. Inventory Management Business Logic

### Stock Management Process

```mermaid
graph TD
    A[Inventory Update Request] --> B{Update Type}
    B -->|Purchase| C[Add Stock Process]
    B -->|Sale| D[Remove Stock Process]
    B -->|Adjustment| E[Stock Adjustment Process]
    
    C --> F[Validate Supplier]
    F --> G[Update Stock Quantity]
    G --> H[Create Purchase Record]
    H --> I[Update Average Cost]
    I --> J[Log Inventory Transaction]
    
    D --> K[Validate Stock Availability]
    K --> L{Sufficient Stock?}
    L -->|No| M[Return Insufficient Stock]
    L -->|Yes| N[Update Stock Quantity]
    N --> O[Create Sales Record]
    O --> P[Log Inventory Transaction]
    
    E --> Q[Validate Adjustment Reason]
    Q --> R[Update Stock Quantity]
    R --> S[Create Adjustment Record]
    S --> T[Log Inventory Transaction]
    
    J --> U[Check Low Stock Alerts]
    P --> U
    T --> U
    U --> V{Stock Below Threshold?}
    V -->|Yes| W[Trigger Low Stock Alert]
    V -->|No| X[Process Complete]
```

### Low Stock Alert System

```mermaid
graph TD
    A[Stock Level Changed] --> B[Get Current Stock Level]
    B --> C[Get Reorder Threshold]
    C --> D{Stock Below Threshold?}
    D -->|No| E[No Alert Needed]
    D -->|Yes| F[Check Recent Alerts]
    F --> G{Alert Recently Sent?}
    G -->|Yes| E
    G -->|No| H[Calculate Recommended Order]
    H --> I[Get Supplier Information]
    I --> J[Generate Alert Notification]
    J --> K[Send Email to Manager]
    K --> L[Log Alert Sent]
    L --> M[Update Last Alert Timestamp]
```

## 5. Accounting Business Logic

### Revenue Recognition Process

```mermaid
graph TD
    A[Service Completed] --> B[Calculate Service Revenue]
    B --> C[Create Journal Entry]
    C --> D[Debit Cash/Bank Account]
    D --> E[Credit Service Revenue]
    E --> F[Create Service Invoice]
    F --> G[Update Customer Account]
    G --> H[Send Invoice to Customer]
    H --> I[Update Financial Reports]
```

### Expense Tracking Process

```mermaid
graph TD
    A[Expense Incurred] --> B[Validate Expense Category]
    B --> C[Calculate Expense Amount]
    C --> D[Create Expense Record]
    D --> E[Debit Expense Account]
    E --> F[Credit Cash/Payable]
    F --> G[Attach Supporting Documents]
    G --> H[Update Budget Tracking]
    H --> I[Generate Expense Report]
```

## 6. HR Management Business Logic

### Employee Management Process

```mermaid
graph TD
    A[Employee Management Request] --> B{Operation Type}
    B -->|Hire| C[Employee Onboarding]
    B -->|Update| D[Employee Information Update]
    B -->|Terminate| E[Employee Offboarding]
    
    C --> F[Create Employee Record]
    F --> G[Assign User Account]
    G --> H[Set RBAC Roles]
    H --> I[Generate Employee ID]
    I --> J[Send Welcome Email]
    
    D --> K[Validate Changes]
    K --> L[Update Employee Data]
    L --> M[Update User Account]
    M --> N[Log Changes]
    
    E --> O[Deactivate User Account]
    O --> P[Update Employee Status]
    P --> Q[Process Final Payroll]
    Q --> R[Revoke Access Rights]
    R --> S[Generate Exit Report]
```

### Payroll Processing Logic

```mermaid
graph TD
    A[Payroll Period End] --> B[Get Active Employees]
    B --> C[For Each Employee]
    C --> D[Calculate Base Salary]
    D --> E[Add Overtime Pay]
    E --> F[Add Bonuses]
    F --> G[Subtract Deductions]
    G --> H[Calculate Net Pay]
    H --> I[Generate Payslip]
    I --> J[Update Payroll Records]
    J --> K{More Employees?}
    K -->|Yes| C
    K -->|No| L[Process Bank Transfers]
    L --> M[Send Payroll Reports]
```

## 7. CRM Business Logic

### Customer Relationship Management

```mermaid
graph TD
    A[Customer Interaction] --> B[Log Customer Activity]
    B --> C[Update Customer Profile]
    C --> D{High Value Customer?}
    D -->|Yes| E[Trigger VIP Workflow]
    D -->|No| F[Standard Service Process]
    
    E --> G[Assign Account Manager]
    G --> H[Set Priority Support]
    H --> I[Enable Special Promotions]
    
    F --> J[Standard Support Queue]
    J --> K[Regular Service Process]
    
    I --> L[Schedule Follow-up]
    K --> L
    L --> M[Send Customer Satisfaction Survey]
    M --> N[Update Customer Score]
```

### Lead Management Process

```mermaid
graph TD
    A[New Lead Generated] --> B[Validate Lead Information]
    B --> C[Assign Lead Score]
    C --> D[Assign to Sales Rep]
    D --> E[Schedule Initial Contact]
    E --> F[Log Contact Attempt]
    F --> G{Lead Qualified?}
    G -->|No| H[Nurture Campaign]
    G -->|Yes| I[Convert to Customer]
    H --> J[Send Follow-up Materials]
    J --> K[Schedule Next Contact]
    K --> G
    I --> L[Create Customer Record]
    L --> M[Transfer to Account Management]
```

---

## Business Logic Key Points

These flowcharts focus on the **core business processes** that drive your Auto Supplies & Services system:

### Process Characteristics:
- **Decision Logic** - Business rules and validation steps
- **Data Flow** - How business data moves through processes
- **State Transitions** - Status changes and their triggers
- **Integration Points** - Where business processes connect
- **Error Handling** - Business exception management

### Business Domains Covered:
- **Service Booking** - Customer appointment and service management
- **Customer Management** - Authentication, registration, and relationships
- **Order Processing** - Sales workflow and fulfillment
- **Inventory Management** - Stock control and alerts
- **Accounting** - Financial transactions and reporting
- **Human Resources** - Employee and payroll management
- **CRM** - Customer relationship and lead management

### Usage:
1. Use these diagrams to understand business process flows
2. Reference when implementing new business logic
3. Guide business requirement discussions
4. Document business rules for stakeholders
