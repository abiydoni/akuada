<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// 1. Marketplace Public Web (Tokopedia B2B style)
$routes->get('/', 'Home::index');
$routes->get('products', 'ProductController::index');
$routes->get('product/(:segment)', 'ProductController::detail/$1');
$routes->post('product/sample/(:num)', 'ProductController::requestSample/$1');
$routes->get('page/(:segment)', 'PageController::show/$1');
$routes->get('help-center', 'SupportTicketController::publicHelpCenter');
$routes->post('help-center/submit', 'SupportTicketController::publicSubmit');
$routes->get('help-center/track', 'SupportTicketController::publicTrack');
$routes->post('help-center/track/reply', 'SupportTicketController::publicReply');

// 2. B2B Cart & Checkout
$routes->get('cart', 'CartController::index');
$routes->post('cart/add', 'CartController::add');
$routes->post('cart/update', 'CartController::update');
$routes->post('cart/remove/(:segment)', 'CartController::remove/$1');
$routes->match(['GET', 'POST'], 'cart/quotation', 'CartController::quotation');
$routes->get('quotations/view/(:num)', 'QuotationController::view/$1');
$routes->post('quotations/(:num)/revise', 'QuotationController::revise/$1');
$routes->post('quotations/(:num)/to-po', 'QuotationController::convertToPo/$1');
$routes->post('quotations/(:num)/delete', 'QuotationController::delete/$1');
$routes->get('checkout', 'CartController::checkout');
$routes->post('checkout/process', 'CartController::processCheckout');

// 3. Request For Quotation (RFQ)
$routes->get('rfq', 'RfqController::index');
$routes->get('rfq/create', 'RfqController::create');
$routes->post('rfq/store', 'RfqController::store');
$routes->get('rfq/(:num)', 'RfqController::detail/$1');
$routes->get('rfq/quotation/(:num)', 'RfqController::quotation/$1');

// 4. Authentication & Quick Role Switcher
$routes->group('auth', function ($routes) {
    $routes->get('login', 'AuthController::login');
    $routes->post('login/process', 'AuthController::processLogin');
    $routes->get('login/process', static fn() => redirect()->to('/auth/login'));
    $routes->get('register', 'AuthController::register');
    $routes->post('register/process', 'AuthController::processRegister');
    $routes->get('register/process', static fn() => redirect()->to('/auth/register'));
    $routes->get('forgot-password', 'AuthController::forgotPassword');
    $routes->post('forgot-password', 'AuthController::sendResetLink');
    $routes->get('reset-password/(:segment)', 'AuthController::resetPassword/$1');
    $routes->post('reset-password', 'AuthController::processResetPassword');
    $routes->get('logout', 'AuthController::logout');
    $routes->get('switch-role/(:segment)', 'AuthController::switchRole/$1');
});

// 4b. Akses Khusus HP Kurir / Driver Armada Vendor (Berbasis Token Tanpa Perlu Login)
$routes->get('delivery/(:segment)', 'DeliveryController::mobileView/$1');
$routes->post('delivery/update/(:segment)', 'DeliveryController::mobileUpdate/$1');

// 4c. Unduh / Preview Dokumen Legalitas KYB Terenkripsi (AES-256, Wajib Login Admin / Pemilik)
$routes->get('secure-docs/kyb/(:segment)/(:segment)', 'DocumentController::serveKybDocument/$1/$2');

// 5. Dashboard Admin (Platform Superadmin)
$routes->group('admin', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'AdminController::dashboard');
    $routes->get('dashboard', 'AdminController::dashboard');
    
    // 1 & 2. Companies (Vendors & Buyers) - Full CRUD
    $routes->get('vendors', 'AdminController::vendors');
    $routes->get('vendors/create', 'AdminController::createVendor');
    $routes->post('vendors/store', 'AdminController::storeVendor');
    $routes->get('vendors/edit/(:num)', 'AdminController::editVendor/$1');
    $routes->post('vendors/update/(:num)', 'AdminController::updateVendor/$1');
    $routes->get('vendors/delete/(:num)', 'AdminController::deleteVendor/$1');
    $routes->post('vendors/update-fee', 'AdminController::updateVendorFee');
    $routes->get('vendors/toggle/(:num)', 'AdminController::toggleVendorVerification/$1');
    $routes->get('vendors/contract/(:num)', 'AdminController::vendorContract/$1');

    $routes->get('buyers', 'AdminController::buyers');
    $routes->get('buyers/create', 'AdminController::createBuyer');
    $routes->post('buyers/store', 'AdminController::storeBuyer');
    $routes->get('buyers/edit/(:num)', 'AdminController::editBuyer/$1');
    $routes->post('buyers/update/(:num)', 'AdminController::updateBuyer/$1');
    $routes->get('buyers/delete/(:num)', 'AdminController::deleteBuyer/$1');
    $routes->get('buyers/toggle/(:num)', 'AdminController::toggleBuyerVerification/$1');
    $routes->get('buyers/contract/(:num)', 'AdminController::buyerContract/$1');
    $routes->post('buyers/limit', 'AdminController::updateBuyerLimit');
    $routes->post('buyers/top-approval', 'AdminController::updateBuyerTopApproval');
    $routes->post('buyers/update-cashback', 'AdminController::updateBuyerCashbackRate');

    // 3. Categories Management
    $routes->get('categories', 'AdminController::categories');
    $routes->post('categories/store', 'AdminController::storeCategory');
    $routes->post('categories/update/(:num)', 'AdminController::updateCategory/$1');
    $routes->get('categories/delete/(:num)', 'AdminController::deleteCategory/$1');

    // 4 & 5. Products & Product Price Tiers
    $routes->get('products', 'AdminController::products');
    $routes->get('products/template-csv', 'AdminController::downloadTemplateCsv');
    $routes->post('products/import-csv', 'AdminController::importCsv');
    $routes->get('products/toggle/(:num)', 'AdminController::toggleProductStatus/$1');
    $routes->get('products/delete/(:num)', 'AdminController::deleteProduct/$1');

    // 6, 7 & 8. Orders, Order Items & Order Status Logs
    $routes->get('transactions', 'AdminController::transactions');
    $routes->get('transactions/export-excel', 'AdminController::exportTransactionsExcel');
    $routes->get('returns', 'AdminController::returns');
    $routes->get('platform-revenue', 'AdminController::platformRevenue');
    $routes->get('orders/(:num)', 'AdminController::orderDetail/$1');
    $routes->post('transactions/update', 'AdminController::updateOrderStatus');
    $routes->post('orders/approve-overlimit', 'AdminController::approveOverlimit');
    $routes->get('orders/invoice-customer/(:num)', 'AdminController::invoiceCustomer/$1');
    $routes->get('orders/invoice-vendor/(:num)', 'AdminController::invoiceVendor/$1');
    $routes->get('status-logs', 'AdminController::statusLogs');
    $routes->get('audit-logs', 'AdminController::auditLogs');
    $routes->get('audit-logs/export-excel', 'AdminController::exportAuditLogsExcel');
    $routes->get('debts', 'AdminController::debts');
    $routes->get('debts/export-excel', 'AdminController::exportDebtsExcel');
    $routes->post('debts/confirm-buyer', 'AdminController::confirmBuyerPayment');
    $routes->post('debts/reject-buyer', 'AdminController::rejectBuyerPayment');
    $routes->post('debts/pay-vendor', 'AdminController::payVendorDebt');
    $routes->post('debts/remit-ppn', 'AdminController::remitPpn');
    $routes->post('orders/confirm-buyer-payment', 'AdminController::confirmBuyerPaymentDirect');
    $routes->post('orders/reject-buyer-payment', 'AdminController::rejectBuyerPaymentDirect');
    $routes->post('orders/payout-vendor-direct', 'AdminController::payoutVendorDirect');
    $routes->post('orders/forward-design', 'AdminController::forwardDesignToVendor');
    $routes->post('orders/forward-mockup', 'AdminController::forwardMockupToBuyer');
    $routes->get('orders/bast/(:num)', 'AdminController::bast/$1');
    $routes->get('orders/tax-invoice/(:num)', 'AdminController::taxInvoice/$1');
    $routes->get('chat', 'AdminController::chatCenter');
    $routes->get('support-tickets', 'SupportTicketController::adminIndex');
    $routes->get('support-tickets/(:num)', 'SupportTicketController::adminDetail/$1');
    $routes->post('support-tickets/(:num)/reply', 'SupportTicketController::adminReply/$1');
    $routes->post('support-tickets/(:num)/status', 'SupportTicketController::adminUpdateStatus/$1');
    $routes->get('buyer-withdrawals', 'AdminController::buyerWithdrawals');
    $routes->post('buyer-withdrawals/process', 'AdminController::processBuyerWithdrawal');

    // 9 & 10. Official Catalog Quotations & Legacy RFQs
    $routes->get('quotations', 'QuotationController::adminIndex');
    $routes->get('rfqs', 'AdminController::rfqs');
    $routes->get('rfqs/(:num)', 'AdminController::rfqDetail/$1');
    $routes->post('rfqs/update-status', 'AdminController::updateRfqStatus');
    $routes->post('rfqs/forward-design', 'AdminController::forwardRfqDesignToVendor');

    // 11. Users Management (Admin, Vendor, Customer Logins)
    $routes->get('users', 'AdminController::users');
    $routes->post('users/store', 'AdminController::storeUser');
    $routes->post('users/update/(:num)', 'AdminController::updateUser/$1');
    $routes->get('users/toggle/(:num)', 'AdminController::toggleUserStatus/$1');
    $routes->post('users/reset-password/(:num)', 'AdminController::resetUserPassword/$1');
    $routes->get('users/delete/(:num)', 'AdminController::deleteUser/$1');

    // 12. System Settings
    $routes->get('settings', 'AdminController::settings');
    $routes->post('settings/update', 'AdminController::updateSettings');

    // 13. General Ledger & Financial Reporting (Akuntansi & Laporan Keuangan)
    $routes->get('accounting', 'AccountingController::coa');
    $routes->get('accounting/coa', 'AccountingController::coa');
    $routes->post('accounting/coa/store', 'AccountingController::storeCoa');
    $routes->post('accounting/coa/update', 'AccountingController::updateCoa');
    $routes->get('accounting/journals', 'AccountingController::journals');
    $routes->post('accounting/journals/store', 'AccountingController::storeJournal');
    $routes->get('accounting/journals/delete/(:num)', 'AccountingController::deleteJournal/$1');
    $routes->get('accounting/journals/sync', 'AccountingController::syncJournals');
    $routes->get('accounting/ledger', 'AccountingController::ledger');
    $routes->get('accounting/cash-bank', 'AccountingController::cashBank');
    $routes->post('accounting/cash-bank/store', 'AccountingController::storeCashBankTransaction');
    $routes->get('accounting/trial-balance', 'AccountingController::trialBalance');
    $routes->get('accounting/income-statement', 'AccountingController::incomeStatement');
    $routes->get('accounting/income-statement/export-excel', 'AccountingController::exportIncomeStatementExcel');
    $routes->get('accounting/balance-sheet', 'AccountingController::balanceSheet');
    $routes->get('accounting/balance-sheet/export-excel', 'AccountingController::exportBalanceSheetExcel');
    $routes->get('accounting/cash-flow', 'AccountingController::cashFlow');
});

// 6. Dashboard Vendor (Mitra Supplier B2B)
$routes->group('vendor', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'VendorController::dashboard');
    $routes->get('dashboard', 'VendorController::dashboard');
    $routes->get('orders', 'VendorController::orders');
    $routes->get('returns', 'VendorController::returns');
    $routes->get('deliveries', 'VendorController::deliveries');
    $routes->post('orders/assign-driver', 'VendorController::assignDriver');
    $routes->get('orders/(:num)', 'VendorController::orderDetail/$1');
    $routes->get('orders/vendor-invoice/(:num)', 'VendorController::vendorInvoice/$1');
    $routes->get('orders/invoice/(:num)', 'VendorController::vendorInvoice/$1');
    $routes->get('orders/bast/(:num)', 'VendorController::bast/$1');
    $routes->get('orders/tax-invoice/(:num)', 'VendorController::taxInvoice/$1');
    $routes->post('orders/update-shipping', 'VendorController::updateShipping');
    $routes->post('orders/upload-mockup', 'VendorController::uploadDesignMockup');
    $routes->post('orders/review-reply', 'VendorController::replyReview');
    $routes->post('orders/return-respond', 'VendorController::respondReturn');
    $routes->get('chat', 'VendorController::chatCenter');
    $routes->get('help-center', 'SupportTicketController::vendorIndex');
    $routes->post('help-center/store', 'SupportTicketController::vendorStore');
    $routes->get('help-center/(:num)', 'SupportTicketController::vendorDetail/$1');
    $routes->post('help-center/(:num)/reply', 'SupportTicketController::vendorReply/$1');
    $routes->post('help-center/(:num)/close', 'SupportTicketController::vendorClose/$1');
    $routes->get('products', 'VendorController::products');
    $routes->get('products/template-csv', 'VendorController::downloadTemplateCsv');
    $routes->post('products/import-csv', 'VendorController::importCsv');
    $routes->get('products/new', 'VendorController::newProduct');
    $routes->post('products/store', 'VendorController::storeProduct');
    $routes->get('products/edit/(:num)', 'VendorController::editProduct/$1');
    $routes->post('products/update/(:num)', 'VendorController::updateProduct/$1');
    $routes->get('products/delete/(:num)', 'VendorController::deleteProduct/$1');
    $routes->get('rfqs', 'VendorController::rfqs');
    $routes->post('rfqs/quote', 'VendorController::submitQuote');
    $routes->get('company-profile', 'VendorController::companyProfile');
    $routes->post('company-profile/update', 'VendorController::updateCompanyProfile');
    $routes->get('contract', 'VendorController::contract');
    $routes->get('settlements', 'VendorController::settlements');
    $routes->post('settlements/update-bank', 'VendorController::updateBankAccount');
    $routes->post('orders/request-payout', 'VendorController::requestPayout');
    $routes->post('settlements/request-payout', 'VendorController::requestPayout');
});

// 7. Dashboard Customer (Corporate Buyer / Perusahaan)
$routes->group('customer', ['filter' => 'auth'], function ($routes) {
    $routes->get('/', 'CustomerController::dashboard');
    $routes->get('dashboard', 'CustomerController::dashboard');
    $routes->get('orders', 'CustomerController::orders');
    $routes->get('orders/export-excel', 'CustomerController::exportOrdersExcel');
    $routes->post('orders/reorder/(:num)', 'CustomerController::reorder/$1');
    $routes->get('orders/(:num)', 'CustomerController::orderDetail/$1');
    $routes->get('orders/invoice/(:num)', 'CustomerController::invoice/$1');
    $routes->get('orders/bast/(:num)', 'CustomerController::bast/$1');
    $routes->get('orders/tax-invoice/(:num)', 'CustomerController::taxInvoice/$1');
    $routes->post('orders/complete', 'CustomerController::completeOrder');
    $routes->post('orders/confirm-delivery', 'CustomerController::confirmDelivery');
    $routes->post('orders/sign-bast', 'CustomerController::signBast');
    $routes->post('orders/review', 'CustomerController::submitReview');
    $routes->post('orders/return-request', 'CustomerController::requestReturn');
    $routes->post('orders/upload-design', 'CustomerController::uploadOrderDesign');
    $routes->post('orders/respond-mockup', 'CustomerController::respondDesignMockup');
    $routes->get('chat', 'CustomerController::chatCenter');
    $routes->get('help-center', 'SupportTicketController::customerIndex');
    $routes->post('help-center/store', 'SupportTicketController::customerStore');
    $routes->get('help-center/(:num)', 'SupportTicketController::customerDetail/$1');
    $routes->post('help-center/(:num)/reply', 'SupportTicketController::customerReply/$1');
    $routes->post('help-center/(:num)/close', 'SupportTicketController::customerClose/$1');
    $routes->get('quotations', 'QuotationController::customerIndex');
    $routes->get('rfqs', 'CustomerController::rfqs');
    $routes->get('rfqs/accept/(:num)', 'CustomerController::acceptQuote/$1');
    $routes->get('tax-invoices', 'CustomerController::taxInvoices');
    $routes->get('cashback', 'CustomerController::cashback');
    $routes->post('cashback/withdraw', 'CustomerController::requestWithdrawal');
    $routes->get('credit-limit', 'CustomerController::creditLimit');
    $routes->post('credit-limit/request', 'CustomerController::requestLimitIncrease');
    $routes->get('company-profile', 'CustomerController::companyProfile');
    $routes->post('company-profile/update', 'CustomerController::updateCompanyProfile');
    $routes->get('contract', 'CustomerController::contract');
    $routes->get('payables', 'CustomerController::payables');
    $routes->post('payables/pay', 'CustomerController::payDebt');
    $routes->post('orders/pay', 'CustomerController::payOrderDirect');
    $routes->post('orders/simulate-pay', 'CustomerController::simulatePayOrder');
});

// 8. Live Chat & Messaging API
$routes->get('chat', 'ChatController::index');
$routes->get('chat/start-product/(:num)', 'ChatController::startProductChat/$1');
$routes->get('chat/conversations', 'ChatController::getConversations');
$routes->get('chat/messages/(:segment)', 'ChatController::getMessages/$1');
$routes->post('chat/send', 'ChatController::sendMessage');
$routes->get('api/realtime-check', 'ChatController::realtimeCheck');
