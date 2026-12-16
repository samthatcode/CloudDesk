<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\KnowledgeBaseArticleController;
use App\Http\Controllers\KnowledgeBaseCategoryController;
use App\Http\Controllers\OrganizationMemberController;
use App\Http\Controllers\OrganizationSettingsController;
use App\Http\Controllers\NavigationController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalTicketController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TagController;
use App\Http\Controllers\TicketController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public: a logged-out invitee may need to set their account's password here before they can
// authenticate at all — see OrganizationMemberController::acceptInvite.
Route::post('/accept-invite/{token}', [OrganizationMemberController::class, 'acceptInvite']);

Route::middleware(['auth:sanctum', 'organization.context'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/organizations/{organization}/switch', [AuthController::class, 'switchOrganization']);

    Route::put('/account', [AccountController::class, 'updateAccount']);
    Route::put('/account/password', [AccountController::class, 'updateAccountPassword']);

    Route::get('/organization-settings', [OrganizationSettingsController::class, 'getSettings']);
    Route::put('/organization-settings', [OrganizationSettingsController::class, 'updateSettings']);

    Route::get('/reports/overview', [ReportController::class, 'getOverview']);
    Route::get('/sidebar', [NavigationController::class, 'sidebar']);

    Route::get('/tickets', [TicketController::class, 'listTickets']);
    Route::post('/tickets', [TicketController::class, 'createTicket']);
    Route::get('/tickets/{ticket}', [TicketController::class, 'showTicket']);
    Route::put('/tickets/{ticket}', [TicketController::class, 'updateTicket']);
    Route::delete('/tickets/{ticket}', [TicketController::class, 'deleteTicket']);
    Route::post('/tickets/{ticket}/messages', [TicketController::class, 'createTicketMessage']);

    Route::get('/customers', [CustomerController::class, 'listCustomers']);
    Route::post('/customers', [CustomerController::class, 'createCustomer']);
    Route::get('/customers/{customer}', [CustomerController::class, 'getCustomer']);
    Route::put('/customers/{customer}', [CustomerController::class, 'updateCustomer']);
    Route::delete('/customers/{customer}', [CustomerController::class, 'deleteCustomer']);

    Route::get('/departments', [DepartmentController::class, 'listDepartments']);
    Route::post('/departments', [DepartmentController::class, 'createDepartment']);
    Route::get('/departments/{department}', [DepartmentController::class, 'getDepartment']);
    Route::put('/departments/{department}', [DepartmentController::class, 'updateDepartment']);
    Route::delete('/departments/{department}', [DepartmentController::class, 'deleteDepartment']);

    Route::get('/categories', [CategoryController::class, 'listCategories']);
    Route::post('/categories', [CategoryController::class, 'createCategory']);
    Route::get('/categories/{category}', [CategoryController::class, 'getCategory']);
    Route::put('/categories/{category}', [CategoryController::class, 'updateCategory']);
    Route::delete('/categories/{category}', [CategoryController::class, 'deleteCategory']);

    Route::get('/tags', [TagController::class, 'listTags']);
    Route::post('/tags', [TagController::class, 'createTag']);
    Route::put('/tags/{tag}', [TagController::class, 'updateTag']);
    Route::delete('/tags/{tag}', [TagController::class, 'deleteTag']);

    Route::get('/knowledge-base-articles', [KnowledgeBaseArticleController::class, 'listArticles']);
    Route::post('/knowledge-base-articles', [KnowledgeBaseArticleController::class, 'createArticle']);
    Route::get('/knowledge-base-articles/{knowledge_base_article}', [KnowledgeBaseArticleController::class, 'getArticle']);
    Route::put('/knowledge-base-articles/{knowledge_base_article}', [KnowledgeBaseArticleController::class, 'updateArticle']);
    Route::delete('/knowledge-base-articles/{knowledge_base_article}', [KnowledgeBaseArticleController::class, 'deleteArticle']);

    Route::get('/knowledge-base-categories', [KnowledgeBaseCategoryController::class, 'listCategories']);
    Route::post('/knowledge-base-categories', [KnowledgeBaseCategoryController::class, 'createCategory']);
    Route::put('/knowledge-base-categories/{knowledge_base_category}', [KnowledgeBaseCategoryController::class, 'updateCategory']);
    Route::delete('/knowledge-base-categories/{knowledge_base_category}', [KnowledgeBaseCategoryController::class, 'deleteCategory']);

    Route::get('/members', [OrganizationMemberController::class, 'listMembers']);
    Route::post('/members/invite', [OrganizationMemberController::class, 'inviteMember']);
    Route::post('/members/{membership}/resend-invite', [OrganizationMemberController::class, 'resendInvite']);
    Route::delete('/members/{membership}', [OrganizationMemberController::class, 'removeMember']);
});

// Landlord area: no organization.context here, since the platform admin belongs to none.
Route::middleware(['auth:sanctum', 'platform.admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [PlatformAdminController::class, 'dashboard']);
    Route::get('/settings', [PlatformAdminController::class, 'settings']);

    Route::get('/users', [PlatformAdminController::class, 'listUsers']);
    Route::post('/users', [PlatformAdminController::class, 'promoteUser']);
    Route::delete('/users/{user}', [PlatformAdminController::class, 'revokeUser']);

    Route::get('/organizations', [OrganizationController::class, 'listOrganizations']);
    Route::post('/organizations', [OrganizationController::class, 'createOrganization']);
});

// Customer portal: a Customer, not a User — its own guard, and only ever reachable on a tenant
// subdomain (customer.tenant), never the central domain or session-based org picking.
Route::middleware('customer.tenant')->prefix('portal')->group(function () {
    Route::post('/login', [PortalAuthController::class, 'requestLink']);
    Route::post('/verify/{token}', [PortalAuthController::class, 'verify']);

    Route::middleware('auth:customer')->group(function () {
        Route::post('/logout', [PortalAuthController::class, 'logout']);
        Route::get('/me', [PortalAuthController::class, 'me']);

        Route::get('/categories', [PortalTicketController::class, 'listCategories']);
        Route::get('/tickets', [PortalTicketController::class, 'listTickets']);
        Route::post('/tickets', [PortalTicketController::class, 'createTicket']);
        Route::get('/tickets/{ticket}', [PortalTicketController::class, 'showTicket']);
        Route::post('/tickets/{ticket}/messages', [PortalTicketController::class, 'createTicketMessage']);
    });
});
