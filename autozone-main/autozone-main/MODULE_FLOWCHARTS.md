# Module Flowcharts - Auto Supplies & Services System

This document contains Mermaid flowchart diagrams for each module in the Auto Supplies & Services system.

## 1. Controllers Module

### Controllers Architecture Flow

```mermaid
graph TD
    A[HTTP Request] --> B{Route Match?}
    B -->|Yes| C[Router::dispatch]
    B -->|No| D[Legacy File Check]
    
    C --> E[Controller Instantiation]
    E --> F[Method Execution]
    F --> G[Response]
    
    D -->|Found| H[Require Legacy File]
    D -->|Not Found| I[404 Error]
    
    H --> J[Legacy Module Execution]
    J --> G
    
    subgraph "Main Controllers"
        K[HomeController]
        L[AuthController]
        M[AdminDashboardController]
        N[CustomerDashboardController]
    end
    
    subgraph "API Controllers"
        O[BaseApiController]
        P[BookingController]
        Q[CartController]
        R[CheckoutController]
        S[OrderController]
    end
    
    subgraph "Business Controllers"
        T[AccountingController]
        U[CrmController]
        V[HrController]
        W[ProcurementController]
    end
    
    E --> K
    E --> L
    E --> M
    E --> N
    E --> O
    E --> P
    E --> Q
    E --> R
    E --> S
    E --> T
    E --> U
    E --> V
    E --> W
```

### Auth Controller Flow

```mermaid
graph TD
    A[Login Request] --> B{Unified Login?}
    B -->|Yes| C[showUnifiedLogin]
    B -->|No| D{Admin/Customer?}
    
    D -->|Admin| E[showAdminLogin]
    D -->|Customer| F[showCustomerLogin]
    
    C --> G[processAdminLogin]
    C --> H[processCustomerLogin]
    E --> G
    F --> H
    
    G --> I[Validate CSRF]
    I --> J[Check Credentials]
    J --> K[User Model]
    K --> L{Valid?}
    
    L -->|Yes| M[Session Setup]
    L -->|No| N[Error Redirect]
    
    M --> O[RBAC Check]
    O --> P{Privileged Role?}
    P -->|Yes| Q[Resolve RBAC Route]
    P -->|No| R[Dashboard Redirect]
    
    H --> S[Validate CSRF]
    S --> T[Check Customer Credentials]
    T --> U[Customer Model]
    U --> V{Valid?}
    
    V -->|Yes| W[Customer Session]
    V -->|No| X[Error Redirect]
    
    W --> Y[Customer Dashboard]
    
    Q --> Z[Appropriate Module]
    R --> AA[Admin Dashboard]
```

## 2. Core Module

### Core Architecture Flow

```mermaid
graph TD
    A[Application Start] --> B[Autoloader]
    B --> C[Class Loading]
    
    C --> D[Router Initialization]
    D --> E[Route Registration]
    
    E --> F[Database Connection]
    F --> G[Model Initialization]
    
    subgraph "Core Components"
        H[Autoloader]
        I[Router]
        J[Database]
        K[Model]
        L[Helpers]
    end
    
    subgraph "Autoloader Process"
        M[Class Request] --> N{App Namespace?}
        N -->|Yes| O[Convert to Path]
        N -->|No| P[Next Autoloader]
        O --> Q[File Exists?]
        Q -->|Yes| R[Require File]
        Q -->|No| P
    end
    
    subgraph "Database Process"
        S[getConnection] --> T{Connection Exists?}
        T -->|Yes| U[Return Connection]
        T -->|No| V[Create PDO Connection]
        V --> W[Store Static Connection]
        W --> U
    end
    
    subgraph "Router Process"
        X[dispatch] --> Y[Parse URI]
        Y --> Z[Normalize Base Path]
        Z --> AA{Route Found?}
        AA -->|Yes| BB[Instantiate Controller]
        AA -->|No| CC[Check Legacy Files]
        BB --> DD[Call Method]
        CC --> EE{Legacy Found?}
        EE -->|Yes| FF[Require Legacy]
        EE -->|No| GG[404 Error]
    end
```

### Model Base Class Flow

```mermaid
graph TD
    A[Model Instantiation] --> B[Constructor]
    B --> C[Get Database Connection]
    C --> D[Set Table Property]
    
    subgraph "CRUD Operations"
        E[find id] --> F[Prepare SELECT Query]
        F --> G[Execute with ID]
        G --> H[Return Single Record]
        
        I[all] --> J[Prepare SELECT * Query]
        J --> K[Execute Query]
        K --> L[Return All Records]
        
        M[update id data] --> N[Validate Column Names]
        N --> O[Build SET Clauses]
        O --> P[Prepare UPDATE Query]
        P --> Q[Execute with Data]
        Q --> R[Return Success/Failure]
    end
    
    subgraph "Validation Process"
        S[Column Name Check] --> T{Valid Pattern?}
        T -->|Yes| U[Allow Column]
        T -->|No| V[Throw Exception]
    end
    
    N --> S
```

## 3. Services Module

### Services Architecture Flow

```mermaid
graph TD
    A[Controller Request] --> B[Service Layer]
    B --> C[Business Logic]
    C --> D[Database Operations]
    D --> E[Response]
    
    subgraph "Core Services"
        F[BookingService]
        G[RbacService]
        H[CartService]
        I[CheckoutService]
        J[OrderService]
    end
    
    subgraph "Business Services"
        K[AuditService]
        L[NotificationService]
        M[DashboardService]
        N[CustomerDashboardService]
    end
    
    subgraph "Integration Services"
        O[OperationsIntegrationService]
        P[InventoryAlertService]
        Q[DssRecommendationService]
        Q[SchemaInspectorService]
    end
    
    B --> F
    B --> G
    B --> H
    B --> I
    B --> J
    B --> K
    B --> L
    B --> M
    B --> N
    B --> O
    B --> P
    B --> Q
```

### Booking Service Flow

```mermaid
graph TD
    A[Create Booking Request] --> B[Validate Input]
    B --> C[Check Service Availability]
    C --> D[Check Duplicate Booking]
    D --> E[Check Capacity Limit]
    E --> F[Create Booking Record]
    F --> G[Audit Log Entry]
    G --> H[Return Booking ID]
    
    subgraph "Status Update Flow"
        I[Update Status Request] --> J{Admin/Customer?}
        J -->|Admin| K[validateAdminTransition]
        J -->|Customer| L[validateCustomerTransition]
        
        K --> M[Check Transition Rules]
        L --> N[Check Allowed Statuses]
        
        M --> O[Update Database]
        N --> O
        
        O --> P{Status = Completed?}
        P -->|Yes| Q[Sync to Service History]
        P -->|No| R[Return Updated Booking]
        
        Q --> S[Deduct Supplies]
        S --> T[Create Accounting Entry]
        T --> R
    end
    
    subgraph "Supply Deduction Flow"
        U[Get Service Requirements] --> V[Find Required Supplies]
        V --> W[For Each Supply]
        W --> X[Update Stock Quantity]
        X --> Y[Log Usage]
        Y --> Z[Check Low Stock]
        Z --> AA[Send Alert if Low]
    end
    
    Q --> U
```

### RBAC Service Flow

```mermaid
graph TD
    A[Permission Check] --> B[Get User ID]
    B --> C[Get Staff Access]
    C --> D{User Exists?}
    D -->|No| E[Return Forbidden]
    D -->|Yes| F{Is Owner?}
    F -->|Yes| G[Allow All]
    F -->|No| H[Get Staff ID]
    H --> I[Get User Permissions]
    I --> J[Check Specific Permission]
    J --> K{Has Permission?}
    K -->|Yes| L[Allow Access]
    K -->|No| M[Return Forbidden]
    
    subgraph "Permission Management"
        N[fetchModulesWithPermissions] --> O[Query Modules]
        O --> P[Group by Module]
        P --> Q[Return Module Tree]
        
        R[getRolesByTenant] --> S[Query Roles]
        S --> T[Return Role List]
        
        U[getStaffDirectory] --> V[Query Staff]
        V --> W[Join with Roles]
        W --> X[Return Staff Directory]
    end
    
    subgraph "Audit Process"
        Y[audit] --> Z[Create Audit Entry]
        Z --> AA[Log Action Details]
        AA --> BB[Store in Database]
    end
```

## 4. Models Module

### Models Architecture Flow

```mermaid
graph TD
    A[Service Request] --> B[Model Layer]
    B --> C[Database Query]
    C --> D[Data Processing]
    D --> E[Return Result]
    
    subgraph "Model Classes"
        F[User Model]
        G[Customer Model]
        H[Base Model]
    end
    
    subgraph "User Model Operations"
        I[findByEmail] --> J[Prepare User Query]
        J --> K[Execute with Email]
        K --> L[Return User Data]
        
        M[updateLastLogin] --> N[Call Base Update]
        N --> O[Update Timestamp]
    end
    
    subgraph "Customer Model Operations"
        P[findActiveByEmail] --> Q[Prepare Customer Query]
        Q --> R[Execute with Email + Active Status]
        R --> S[Return Customer Data]
        
        T[updateLastLogin] --> U[Call Base Update]
        U --> V[Update Timestamp]
    end
    
    B --> F
    B --> G
    F --> I
    F --> M
    G --> P
    G --> T
    
    F --> H
    G --> H
```

### Model Inheritance Flow

```mermaid
graph TD
    A[Base Model] --> B[User Model]
    A --> C[Customer Model]
    
    subgraph "Base Model Features"
        D[Database Connection]
        E[find Method]
        F[all Method]
        G[update Method]
        H[Table Property]
    end
    
    subgraph "User Model Extensions"
        I[findByEmail Method]
        J[updateLastLogin Method]
        K[Users Table]
    end
    
    subgraph "Customer Model Extensions"
        L[findActiveByEmail Method]
        M[updateLastLogin Method]
        N[Customers Table]
    end
    
    A --> D
    A --> E
    A --> F
    A --> G
    A --> H
    
    B --> I
    B --> J
    B --> K
    
    C --> L
    C --> M
    C --> N
```

## 5. Middleware Module

### Middleware Architecture Flow

```mermaid
graph TD
    A[Request] --> B[Authentication Check]
    B --> C{User Authenticated?}
    C -->|No| D[401 Unauthorized]
    C -->|Yes| E[RBAC Check]
    
    E --> F[Get User Access]
    F --> G{Access Valid?}
    G -->|No| H[403 Forbidden]
    G -->|Yes| I[Permission Check]
    
    I --> J{Has Permission?}
    J -->|No| H
    J -->|Yes| K[Allow Access]
    
    subgraph "RBAC Guard Methods"
        L[requirePermission]
        M[requireAnyPermission]
        N[sessionRole]
        O[isLegacyPrivilegedRole]
    end
    
    subgraph "Permission Types"
        P[Single Permission]
        Q[Multiple Permissions]
        R[Legacy Role Check]
    end
    
    L --> P
    M --> Q
    N --> R
    O --> R
```

### RBAC Guard Flow

```mermaid
graph TD
    A[Permission Request] --> B[Check Session User ID]
    B --> C{User ID Exists?}
    C -->|No| D[401 Unauthorized]
    C -->|Yes| E[Get Staff Access]
    
    E --> F{Access Found?}
    F -->|No| G[403 Forbidden]
    F -->|Yes| H{Is Owner?}
    H -->|Yes| I[Full Access]
    H -->|No| J{Has Staff ID?}
    
    J -->|No| K{Legacy Privileged Role?}
    K -->|Yes| L[Allow with System Role]
    K -->|No| M[403 Forbidden]
    
    J -->|Yes| N[Check Permission]
    N --> O{Permission Granted?}
    O -->|Yes| P[Allow Access]
    O -->|No| Q[403 Forbidden]
    
    subgraph "Legacy Role Check"
        R[Admin Role]
        S[Owner Role]
        T[Manager Role]
    end
    
    K --> R
    K --> S
    K --> T
```

## 6. System Integration Flow

### Complete Request Flow

```mermaid
graph TD
    A[HTTP Request] --> B[Router]
    B --> C[Controller]
    C --> D[Middleware Check]
    D --> E[Service Layer]
    E --> F[Model Layer]
    F --> G[Database]
    G --> H[Response]
    H --> I[HTTP Response]
    
    subgraph "Request Processing"
        J[URI Parsing]
        K[Route Matching]
        L[Controller Instantiation]
    end
    
    subgraph "Security Layer"
        M[Authentication]
        N[Authorization]
        O[Permission Check]
    end
    
    subgraph "Business Logic"
        P[Validation]
        Q[Processing]
        R[Data Transformation]
    end
    
    subgraph "Data Layer"
        S[Query Building]
        T[Database Operations]
        U[Result Mapping]
    end
    
    B --> J
    B --> K
    C --> L
    D --> M
    D --> N
    D --> O
    E --> P
    E --> Q
    E --> R
    F --> S
    F --> T
    F --> U
```

### Module Dependencies

```mermaid
graph LR
    A[Controllers] --> B[Services]
    A --> C[Middleware]
    B --> D[Models]
    B --> E[Core]
    D --> E
    C --> B
    F[Config] --> E
    G[Database] --> E
    
    subgraph "Layer 1 - Presentation"
        H[Views]
        I[API Endpoints]
    end
    
    subgraph "Layer 2 - Application"
        J[Controllers]
        K[Middleware]
    end
    
    subgraph "Layer 3 - Business"
        L[Services]
        M[Business Logic]
    end
    
    subgraph "Layer 4 - Data"
        N[Models]
        O[Database]
    end
    
    subgraph "Layer 5 - Infrastructure"
        P[Core]
        Q[Config]
        R[Helpers]
    end
    
    A --> H
    A --> I
    J --> K
    K --> L
    L --> M
    L --> N
    N --> O
    O --> P
    P --> Q
    P --> R
```

---

## Usage Instructions

1. Copy the Mermaid code for any module you want to visualize
2. Paste it into a Mermaid-compatible editor (like GitHub, GitLab, or online Mermaid editors)
3. The flowchart will be rendered automatically

Each flowchart shows:
- **Process flows** - How data moves through the system
- **Decision points** - Conditional logic and branching
- **Component relationships** - How modules interact
- **Data transformations** - How data is processed and stored

These diagrams help understand the system architecture and can be used for:
- Onboarding new developers
- System documentation
- Planning modifications
- Troubleshooting issues
