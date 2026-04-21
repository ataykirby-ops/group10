<?php
// routes/web.php

use App\Core\Router;

$router = new Router();

// Test Route for Phase 1
$router->get('/test-mvc', 'HomeController', 'test');

// Authentication Routes
$router->get('/', 'HomeController', 'landing');
$router->get('/index.php', 'AuthController', 'showUnifiedLogin'); // Redirect legacy root access
$router->get('/login', 'AuthController', 'showUnifiedLogin');
$router->get('/login.php', 'AuthController', 'showUnifiedLogin');

$router->get('/admin_login.php', 'AuthController', 'showAdminLogin'); // Redirect legacy url
$router->get('/admin/login', 'AuthController', 'showAdminLogin');
$router->post('/admin/login', 'AuthController', 'processAdminLogin');

$router->get('/customer_login.php', 'AuthController', 'showCustomerLogin'); // Redirect legacy url
$router->get('/customer/login', 'AuthController', 'showCustomerLogin');
$router->post('/customer/login', 'AuthController', 'processCustomerLogin');

$router->get('/logout', 'AuthController', 'logout');

// Core Application Routes
$router->get('/dashboard.php', 'DashboardController', 'index');
$router->get('/dashboard', 'DashboardController', 'index');
$router->get('/no-permissions', 'AccessController', 'noPermissions');
$router->get('/no_permissions.php', 'AccessController', 'noPermissions');

$router->get('/admin_dashboard.php', 'AdminDashboardController', 'index');
$router->get('/admin/dashboard', 'AdminDashboardController', 'index');

$router->get('/customer_dashboard.php', 'CustomerDashboardController', 'index');
$router->get('/customer/dashboard', 'CustomerDashboardController', 'index');

// RBAC Management Route
$router->get('/settings/roles', 'RbacController', 'settingsRoles');

// --- API Routes ---
$router->get('/api/search', 'Api\SearchController', 'search');
$router->get('/api/search_shops', 'Api\SearchController', 'searchShops');
$router->post('/api/calculate_dss_score', 'Api\DssController', 'calculateScore');
$router->get('/api/dss/operations_health', 'Api\DssController', 'operationsHealth');
$router->get('/api/dss/recommendations', 'Api\DssController', 'recommendations');
$router->get('/api/dss/restock', 'Api\DssController', 'restockRecommendations');
$router->get('/api/dss/suggestions', 'Api\DssController', 'suggestions');
$router->get('/api/reports/operations_summary', 'Api\OperationsController', 'summary');

$router->get('/api/attendance/my_records', 'Api\AttendanceController', 'myRecords');
$router->post('/api/attendance/check_in', 'Api\AttendanceController', 'checkIn');
$router->post('/api/attendance/check_out', 'Api\AttendanceController', 'checkOut');
$router->get('/api/attendance/list', 'Api\AttendanceController', 'listRecords');
$router->get('/api/attendance/settings', 'Api\AttendanceController', 'getSettings');
$router->post('/api/attendance/settings', 'Api\AttendanceController', 'updateSettings');

$router->get('/api/payroll/periods', 'Api\PayrollController', 'listPeriods');
$router->post('/api/payroll/periods/create', 'Api\PayrollController', 'createPeriod');
$router->post('/api/payroll/periods/generate', 'Api\PayrollController', 'generateEntries');
$router->get('/api/payroll/entries', 'Api\PayrollController', 'listEntries');
$router->post('/api/payroll/periods/approve', 'Api\PayrollController', 'approvePeriod');
$router->post('/api/payroll/periods/release', 'Api\PayrollController', 'releasePeriod');

// Audit Trail
$router->get('/api/audit/recent', 'Api\AuditController', 'recent');
$router->get('/api/audit/customer_timeline', 'Api\AuditController', 'customerTimeline');

// System Health
$router->get('/api/system/health', 'Api\SystemHealthController', 'check');

$router->get('/api/booking/service_types', 'Api\BookingController', 'serviceTypes');
$router->get('/api/booking/services', 'Api\BookingController', 'services');
$router->get('/api/booking/shop_services', 'Api\BookingController', 'shopServices');
$router->post('/api/booking/create', 'Api\BookingController', 'create');
$router->post('/api/booking/update_status', 'Api\BookingController', 'updateStatus');

$router->post('/api/checkout/submit', 'Api\CheckoutController', 'submit');

$router->post('/api/payments/order/checkout', 'Api\PaymentController', 'createOrderCheckout');
$router->post('/api/payments/booking/checkout', 'Api\PaymentController', 'createBookingCheckout');
$router->get('/api/payments/order/status', 'Api\PaymentController', 'orderStatus');
$router->get('/api/payments/booking/status', 'Api\PaymentController', 'bookingStatus');
$router->post('/api/payments/webhook/paymongo', 'Api\PaymentWebhookController', 'payMongo');
$router->post('/api/webhooks/paymongo', 'Api\PaymentWebhookController', 'payMongo');
$router->post('/api/paymongo/webhook', 'Api\PaymentWebhookController', 'payMongo');

$router->post('/api/orders/update_status', 'Api\OrderController', 'updateStatus');
$router->get('/api/orders/list', 'Api\OrderController', 'listOrders');
$router->get('/api/orders/details', 'Api\OrderController', 'details');

$router->get('/api/cart/list', 'Api\CartController', 'list');
$router->post('/api/cart/add', 'Api\CartController', 'add');
$router->post('/api/cart/remove', 'Api\CartController', 'remove');

$router->get('/api/notifications/poll', 'Api\NotificationController', 'poll');
$router->post('/api/notifications/mark_read', 'Api\NotificationController', 'markRead');
$router->get('/api/notifications/customer_poll', 'Api\NotificationController', 'customerPoll');
$router->post('/api/notifications/customer_mark_read', 'Api\NotificationController', 'customerMarkRead');

$router->get('/api/messages/conversations', 'Api\MessagingController', 'listConversations');
$router->post('/api/messages/conversations', 'Api\MessagingController', 'createConversation');
$router->get('/api/messages/list', 'Api\MessagingController', 'listMessages');
$router->post('/api/messages/send', 'Api\MessagingController', 'sendMessage');
$router->post('/api/messages/mark_read', 'Api\MessagingController', 'markRead');

$router->get('/api/reviews/list', 'Api\ReviewController', 'list');
$router->post('/api/reviews/create', 'Api\ReviewController', 'create');
$router->post('/api/reviews/delete', 'Api\ReviewController', 'delete');
$router->get('/api/reviews/reviewable_items', 'Api\ReviewController', 'reviewableItems');
$router->post('/api/reviews/report', 'Api\ReviewReportController', 'create');
$router->get('/api/reviews/reports/list', 'Api\ReviewReportController', 'list');
$router->post('/api/reviews/reports/resolve', 'Api\ReviewReportController', 'resolve');
$router->post('/api/reviews/moderate/remove', 'Api\ReviewReportController', 'remove');

$router->get('/api/rbac/state', 'Api\RbacController', 'state');
$router->get('/api/rbac/state_revision', 'Api\RbacController', 'stateRevision');
$router->get('/api/rbac/state_stream', 'Api\RbacController', 'stateStream');
$router->get('/api/rbac/modules', 'Api\RbacController', 'modules');
$router->get('/api/rbac/roles', 'Api\RbacController', 'roles');
$router->post('/api/rbac/create_role', 'Api\RbacController', 'createRole');
$router->get('/api/rbac/role_permissions', 'Api\RbacController', 'rolePermissions');
$router->post('/api/rbac/update_role_permissions', 'Api\RbacController', 'updateRolePermissions');
$router->get('/api/rbac/staff_permission_overrides', 'Api\RbacController', 'staffPermissionOverrides');
$router->post('/api/rbac/update_staff_permission_overrides', 'Api\RbacController', 'updateStaffPermissionOverrides');
$router->post('/api/rbac/create_staff', 'Api\RbacController', 'createStaff');
$router->post('/api/rbac/assign_role', 'Api\RbacController', 'assignRole');
$router->post('/api/rbac/remove_role', 'Api\RbacController', 'removeRole');
$router->post('/api/rbac/delete_staff', 'Api\RbacController', 'deleteStaff');
$router->get('/api/rbac/audit_log', 'Api\RbacController', 'auditLog');
$router->get('/api/rbac/job_titles', 'Api\RbacController', 'jobTitles');
$router->post('/api/rbac/create_job_title', 'Api\RbacController', 'createJobTitle');
$router->post('/api/rbac/update_job_title', 'Api\RbacController', 'updateJobTitle');
$router->post('/api/rbac/sync_job_title', 'Api\RbacController', 'syncJobTitle');

// For backwards compatibility before we change all JS fetch() calls:
$router->get('/api/search.php', 'Api\SearchController', 'search');
$router->get('/api/search_shops.php', 'Api\SearchController', 'searchShops');
$router->post('/api/calculate_dss_score.php', 'Api\DssController', 'calculateScore');
$router->get('/api/dss/operations_health.php', 'Api\DssController', 'operationsHealth');
$router->get('/api/dss/recommendations.php', 'Api\DssController', 'recommendations');
$router->get('/api/dss/restock.php', 'Api\DssController', 'restockRecommendations');
$router->get('/api/dss/suggestions.php', 'Api\DssController', 'suggestions');
$router->get('/api/reports/operations_summary.php', 'Api\OperationsController', 'summary');

$router->get('/api/attendance/my_records.php', 'Api\AttendanceController', 'myRecords');
$router->post('/api/attendance/check_in.php', 'Api\AttendanceController', 'checkIn');
$router->post('/api/attendance/check_out.php', 'Api\AttendanceController', 'checkOut');
$router->get('/api/attendance/list.php', 'Api\AttendanceController', 'listRecords');
$router->get('/api/attendance/settings.php', 'Api\AttendanceController', 'getSettings');
$router->post('/api/attendance/settings.php', 'Api\AttendanceController', 'updateSettings');

$router->get('/api/payroll/periods.php', 'Api\PayrollController', 'listPeriods');
$router->post('/api/payroll/periods/create.php', 'Api\PayrollController', 'createPeriod');
$router->post('/api/payroll/periods/generate.php', 'Api\PayrollController', 'generateEntries');
$router->get('/api/payroll/entries.php', 'Api\PayrollController', 'listEntries');
$router->post('/api/payroll/periods/approve.php', 'Api\PayrollController', 'approvePeriod');
$router->post('/api/payroll/periods/release.php', 'Api\PayrollController', 'releasePeriod');

$router->get('/api/booking/service_types.php', 'Api\BookingController', 'serviceTypes');
$router->get('/api/booking/services.php', 'Api\BookingController', 'services');
$router->post('/api/booking/create.php', 'Api\BookingController', 'create');
$router->post('/api/booking/update_status.php', 'Api\BookingController', 'updateStatus');

$router->post('/api/checkout/submit.php', 'Api\CheckoutController', 'submit');

$router->post('/api/payments/order/checkout.php', 'Api\PaymentController', 'createOrderCheckout');
$router->post('/api/payments/booking/checkout.php', 'Api\PaymentController', 'createBookingCheckout');
$router->get('/api/payments/order/status.php', 'Api\PaymentController', 'orderStatus');
$router->get('/api/payments/booking/status.php', 'Api\PaymentController', 'bookingStatus');
$router->post('/api/payments/webhook/paymongo.php', 'Api\PaymentWebhookController', 'payMongo');
$router->post('/api/webhooks/paymongo.php', 'Api\PaymentWebhookController', 'payMongo');
$router->post('/api/paymongo/webhook.php', 'Api\PaymentWebhookController', 'payMongo');

$router->post('/api/orders/update_status.php', 'Api\OrderController', 'updateStatus');
$router->get('/api/orders/list.php', 'Api\OrderController', 'listOrders');
$router->get('/api/orders/details.php', 'Api\OrderController', 'details');

$router->get('/api/cart/list.php', 'Api\CartController', 'list');
$router->post('/api/cart/add.php', 'Api\CartController', 'add');
$router->post('/api/cart/remove.php', 'Api\CartController', 'remove');

$router->get('/api/notifications/poll.php', 'Api\NotificationController', 'poll');
$router->post('/api/notifications/mark_read.php', 'Api\NotificationController', 'markRead');
$router->get('/api/notifications/customer_poll.php', 'Api\NotificationController', 'customerPoll');
$router->post('/api/notifications/customer_mark_read.php', 'Api\NotificationController', 'customerMarkRead');

$router->get('/api/messages/conversations.php', 'Api\MessagingController', 'listConversations');
$router->post('/api/messages/conversations.php', 'Api\MessagingController', 'createConversation');
$router->get('/api/messages/list.php', 'Api\MessagingController', 'listMessages');
$router->post('/api/messages/send.php', 'Api\MessagingController', 'sendMessage');
$router->post('/api/messages/mark_read.php', 'Api\MessagingController', 'markRead');

$router->get('/api/reviews/list.php', 'Api\ReviewController', 'list');
$router->post('/api/reviews/create.php', 'Api\ReviewController', 'create');
$router->post('/api/reviews/delete.php', 'Api\ReviewController', 'delete');
$router->get('/api/reviews/reviewable_items.php', 'Api\ReviewController', 'reviewableItems');
$router->post('/api/reviews/report.php', 'Api\ReviewReportController', 'create');
$router->get('/api/reviews/reports/list.php', 'Api\ReviewReportController', 'list');
$router->post('/api/reviews/reports/resolve.php', 'Api\ReviewReportController', 'resolve');
$router->post('/api/reviews/moderate/remove.php', 'Api\ReviewReportController', 'remove');

$router->get('/api/rbac/state_revision.php', 'Api\RbacController', 'stateRevision');
$router->get('/api/rbac/state_stream.php', 'Api\RbacController', 'stateStream');

// --- Admin Module Routes ---
// CRM
$router->get('/admin/crm', 'CrmController', 'index');
$router->get('/admin/crm/leads', 'CrmController', 'leads');
$router->post('/admin/crm/leads/create', 'CrmController', 'createLead');
$router->post('/admin/crm/leads/delete', 'CrmController', 'deleteLead');
$router->get('/admin/crm/interactions', 'CrmController', 'interactions');
$router->post('/admin/crm/interactions/create', 'CrmController', 'createInteraction');

// HR
$router->get('/admin/hr', 'HrController', 'index');
$router->get('/admin/hr/employees', 'HrController', 'employees');
$router->get('/admin/hr/leaves', 'HrController', 'leaves');
$router->get('/admin/hr/attendance', 'HrController', 'attendance');
$router->get('/admin/hr/payroll', 'HrController', 'payroll');
// HR product management
$router->get('/admin/hr/products', 'HrController', 'products');
$router->get('/admin/hr/products/add', 'HrController', 'addProduct');
$router->post('/admin/hr/products/create', 'HrController', 'createProduct');
// Edit / Update / Delete
$router->get('/admin/hr/products/edit', 'HrController', 'editProduct');
$router->post('/admin/hr/products/update', 'HrController', 'updateProduct');
$router->post('/admin/hr/products/delete', 'HrController', 'deleteProduct');

// Procurement
$router->get('/admin/procurement', 'ProcurementController', 'index');
$router->get('/admin/procurement/orders', 'ProcurementController', 'orders');
$router->get('/admin/procurement/orders/view', 'ProcurementController', 'view');

// Accounting
$router->get('/admin/accounting', 'AccountingController', 'index');
$router->get('/admin/accounting/invoices', 'AccountingController', 'invoices');
$router->get('/admin/accounting/invoices/view', 'AccountingController', 'invoiceView');

// Bookings (admin)
$router->get('/admin/bookings', 'AdminBookingController', 'index');
$router->get('/admin/reviews/moderation', 'ReviewModerationController', 'index');

// Legacy style admin compatibility route
$router->get('/admin_reviews_moderation.php', 'ReviewModerationController', 'index');

// Add more routes here as we migrate from old individual modules

return $router;
