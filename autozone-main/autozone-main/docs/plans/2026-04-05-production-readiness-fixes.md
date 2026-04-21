# Production Readiness Fixes Implementation Plan

> **For Claude:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task.

**Goal:** Fix all critical and high-severity business logic, security, and data consistency issues identified in the codebase audit.

**Architecture:** Surgical fixes to existing service layer, controllers, middleware, and legacy modules. No new frameworks or major refactors — targeted production-hardening of the existing MVC architecture.

**Tech Stack:** PHP 8.x, MariaDB/MySQL, PDO, vanilla JS

---

## Task List

### Task 1: Fix BookingService — Add Transaction + FOR UPDATE to createBooking()
### Task 2: Fix BookingService — Add Transaction + FOR UPDATE to updateStatusInternal()
### Task 3: Fix CheckoutService — Move stock validation inside transaction with pessimistic locks
### Task 4: Fix CheckoutService — Validate shipping_fee and payment_method server-side
### Task 5: Fix OrderService — Add refund idempotency guard + inventory_restored flag
### Task 6: Fix CartService — Add transaction wrapping for stock safety
### Task 7: Fix inventory column inconsistency (quantity vs stock_quantity)
### Task 8: Fix XSS — Escape decodeURIComponent in 4 legacy/view files (8 instances)
### Task 9: Add CSRF middleware for all API POST endpoints
### Task 10: Add login rate limiting
### Task 11: Add RBAC permission checks to DssController
### Task 12: Add session inactivity timeout
### Task 13: Add booking date/time validation (future dates, real dates, business hours)
### Task 14: Move DB credentials to .env file
