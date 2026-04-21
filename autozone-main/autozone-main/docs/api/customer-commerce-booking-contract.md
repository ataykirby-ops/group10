# Customer Commerce and Booking API Contract

Last updated: 2026-03-24

This document covers the APIs wired for shop search image fallback, booking flow, cart actions, notifications polling, and reviews retirement.

## Base

- Relative base: `api/...`
- Content type for POST: `application/json`
- Auth model:
- Customer session required for booking/cart/search endpoints.
- Staff/owner user session required for notifications endpoints.

## Search

### GET api/search.php

Query params:
- `q` (string, min length 2)
- `type` (`all` | `supplies` | `services` | `shops`)

Response:
```json
{
  "results": {
    "supplies": [
      {
        "id": 1,
        "part_name": "Oil Filter",
        "category": "Filters",
        "unit_price": "350.00",
        "image_url": "/jc/assets/images/placeholders/supply.svg",
        "has_fallback_image": true
      }
    ],
    "services": [],
    "shops": []
  }
}
```

### GET api/search_shops.php

Query params:
- `search` (string)

Response shape is an array:
```json
[
  {
    "id": 7,
    "shop_name": "Sample Auto Shop",
    "city": "Imus",
    "address": "Street",
    "operating_hours": "8AM-6PM",
    "image_url": "/jc/assets/images/placeholders/shop.svg",
    "has_fallback_image": true
  }
]
```

## Booking

### GET api/booking/service_types.php

Query params:
- `search` (optional string)
- `limit` (optional int, max 100)

Response:
```json
{
  "ok": true,
  "items": ["Engine Repair", "Maintenance"]
}
```

### GET api/booking/services.php

Query params:
- `service_type` (optional string)
- `limit` (optional int, max 100)

Response:
```json
{
  "ok": true,
  "items": [
    {
      "id": 11,
      "service_type": "Engine Repair",
      "price": "2500.00",
      "duration_minutes": 120
    }
  ]
}
```

### POST api/booking/create.php

Body:
```json
{
  "shop_id": 3,
  "service_id": 11,
  "booking_date": "2026-03-30",
  "booking_time": "10:00",
  "notes": "Check engine vibration"
}
```

Success response:
```json
{
  "ok": true,
  "booking": {
    "id": 125,
    "status": "created",
    "customer_id": 15,
    "shop_id": 3,
    "service_id": 11,
    "booking_date": "2026-03-30",
    "booking_time": "10:00",
    "estimated_cost": "2500.00"
  }
}
```

Duplicate-slot protected response:
```json
{
  "ok": true,
  "booking": {
    "id": 125,
    "status": "duplicate"
  }
}
```

### POST api/booking/update_status.php

Body:
```json
{
  "booking_id": 125,
  "status": "cancelled"
}
```

Allowed statuses and flow:
- `pending` -> `approved` -> `scheduled` -> `in_progress` -> `completed`
- `pending|approved|scheduled` -> `cancelled`
- `in_progress` -> `no_show`

Notes:
- Admin/staff requires `services.update` permission.
- Customer can only set `cancelled` on own booking.

## Cart

### GET api/cart/list.php

Response:
```json
{
  "ok": true,
  "items": [
    {
      "product_id": 21,
      "quantity": 2,
      "unit_price": "350.00",
      "part_name": "Oil Filter",
      "category": "Filters",
      "image_url": null
    }
  ]
}
```

## Checkout

### POST api/checkout/submit.php

Body:
```json
{
  "shop_id": 3,
  "payment_method": "cash",
  "delivery_date": "2026-03-28",
  "delivery_address": "123 Main Street, Imus",
  "notes": "Ring bell",
  "shipping_fee": 200
}
```

Response:
```json
{
  "ok": true,
  "order": {
    "id": 501,
    "order_number": "ORD-20260324-123000-ABC123",
    "customer_id": 15,
    "shop_id": 3,
    "status": "pending",
    "total_amount": 4950,
    "subtotal": 4241.07,
    "tax": 508.93,
    "shipping": 200
  }
}
```

Behavior:
- Converts cart to order + order items
- Deducts inventory stock
- Clears cart
- Syncs accounting records when related tables exist
- Sends admin/staff notifications for new order

## Orders

### POST api/orders/update_status.php

Body:
```json
{
  "order_id": 501,
  "status": "processing"
}
```

Allowed statuses and flow:
- `pending` -> `confirmed` -> `processing` -> `ready_for_pickup` -> `completed`
- `pending|confirmed|processing|ready_for_pickup` -> `cancelled`

Notes:
- Requires staff permission `orders.update`.
- Triggers customer notification for status change.

### POST api/cart/add.php

Body:
```json
{
  "product_id": 21,
  "quantity": 1,
  "idempotency_key": "21-1-1711300000"
}
```

Response:
```json
{
  "ok": true,
  "result": {
    "status": "added",
    "product_id": 21,
    "quantity_added": 1
  }
}
```

Possible duplicate-click response:
```json
{
  "ok": true,
  "result": {
    "status": "duplicate_ignored"
  }
}
```

### POST api/cart/remove.php

Body:
```json
{
  "product_id": 21
}
```

Response:
```json
{
  "ok": true,
  "removed": true
}
```

## Notifications (Polling Fallback)

### GET api/notifications/poll.php

Query params:
- `after_id` (optional int)
- `limit` (optional int, max 100)

Response:
```json
{
  "ok": true,
  "items": [
    {
      "id": 88,
      "event_type": "booking.created",
      "title": "New service booking",
      "message": "A customer submitted a new service booking request.",
      "entity_type": "booking",
      "entity_id": "125",
      "payload_json": "{...}",
      "is_read": 0,
      "created_at": "2026-03-24 10:00:00"
    }
  ]
}
```

### POST api/notifications/mark_read.php

Body:
```json
{
  "notification_id": 88
}
```

### GET api/notifications/customer_poll.php

Query params:
- `after_id` (optional int)
- `limit` (optional int, max 100)

Response:
```json
{
  "ok": true,
  "items": [
    {
      "id": 101,
      "event_type": "order.status_changed",
      "title": "Order status updated",
      "message": "Your order is now processing.",
      "entity_type": "order",
      "entity_id": "501",
      "is_read": 0,
      "created_at": "2026-03-24 11:20:00"
    }
  ]
}
```

### POST api/notifications/customer_mark_read.php

Body:
```json
{
  "notification_id": 101
}
```

Response:
```json
{
  "ok": true,
  "updated": true
}
```

## Reports and DSS

### GET api/reports/operations_summary.php

Query params:
- `days` (optional int, default 30, max 365)

Auth and permission:
- Staff session required.
- Requires `reports.view` permission.

Response:
```json
{
  "ok": true,
  "summary": {
    "window_days": 30,
    "orders": {
      "total": 42,
      "pending": 5,
      "processing": 8,
      "completed": 27,
      "cancelled": 2,
      "completion_rate": 64.29
    },
    "bookings": {
      "total": 20,
      "pending": 3,
      "scheduled": 4,
      "in_progress": 2,
      "completed": 10,
      "cancelled": 1,
      "completion_rate": 50
    },
    "hr_work_items": {
      "queued": 3,
      "active": 5,
      "done": 9
    },
    "dss": {
      "workflow_health_score": 42.14
    }
  }
}
```

### GET api/dss/operations_health.php

Query params:
- `days` (optional int, default 30)

Response:
```json
{
  "success": true,
  "data": {
    "score": 42.14,
    "summary": {
      "window_days": 30
    }
  }
}
```

## End-to-End Business Lifecycle

### Customer channel
- Login and dashboard: customer_dashboard.php
- Discover shops: customer_shops_search.php
- Add product items and checkout: customer_shop_products.php and customer_checkout.php
- Book services: customer_book_service.php
- Unified customer tracking page for both service bookings and product orders: customer_bookings.php

### Product order lifecycle
- pending -> confirmed -> processing -> ready_for_pickup -> completed
- Cancellation allowed from pending, confirmed, processing, and ready_for_pickup.
- Write targets:
- orders and order_items
- inventory_transactions and auto_supplies quantity deduction
- accounting sync tables when available: invoices and journal_entries
- notifications:
- On create: notify admin/staff recipients for the order shop.
- On status change: notify the customer.

### Service booking lifecycle
- pending -> approved -> scheduled -> in_progress -> completed
- Cancellation allowed from pending, approved, and scheduled.
- in_progress can also move to no_show.
- On completed:
- sync into service_history (idempotent when booking_id is present)
- send customer status notifications
- append CRM interactions
- create HR workload assignment in hr_work_items

### Operations, CRM, HR, Accounting linkage
- OperationsIntegrationService events:
- order.created and order.status_changed
- booking.created and booking.status_changed
- CRM auto-sync:
- upsert crm_leads from customers
- insert crm_interactions for lifecycle events
- HR auto-assign:
- insert/update hr_work_items with queue and in-progress status
- Accounting auto-sync:
- checkout creates invoice/journal records when tables are available
- reports and DSS pull summarized workflow metrics through operations summary APIs

## RBAC and Authorization

- Customer session required:
- booking, cart, checkout, customer notification polling
- Staff session required:
- order status update, reports summary, DSS operations health
- Permission keys:
- orders.update for product order status transitions
- services.update for booking status updates by staff
- reports.view for operations summary access
- UI behavior:
- Admin pages disable restricted action buttons and provide warning titles.
- Backend always validates permissions even when UI controls are bypassed.

## Reviews (Removed)

The reviews module is retired. All review APIs return `410 Gone`.

### GET api/reviews/list.php
### POST api/reviews/create.php
### POST api/reviews/delete.php

Response:
```json
{
  "error": true,
  "message": "Reviews module has been removed from this build."
}
```

## Error Envelope

Typical error payload:
```json
{
  "error": true,
  "message": "Human-readable message"
}
```

Common HTTP status usage:
- `401` Unauthorized
- `405` Method not allowed
- `409` Business conflict (for example unavailable product/service)
- `410` Removed feature
- `422` Validation error
- `500` Server/database error
