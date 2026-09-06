# SecureOps - Secure Organization Management System

[![PHP Version](https://img.shields.io/badge/PHP-8.2%2B-777BB4?logo=php&logoColor=white)](https://php.net)
[![Laravel Framework](https://img.shields.io/badge/Laravel-11.x-FF2D20?logo=laravel&logoColor=white)](https://laravel.com)
[![Security Standard](https://img.shields.io/badge/Security-OWASP%20Top%2010%20Aligned-00599C?logo=owasp&logoColor=white)](https://owasp.org)
[![Tests](https://img.shields.io/badge/Automated%20Tests-42%20Passing-success?logo=phpunit&logoColor=white)](tests/)
[![License](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)

**SecureOps** is an enterprise-grade, portfolio-ready Organization Management System built from the ground up to demonstrate modern full-stack web development paired with rigorous application security engineering. 

Rather than treating security as an afterthought, SecureOps demonstrates **practical defense-in-depth**: multi-tiered role-based access control (RBAC), strict IDOR (Insecure Direct Object Reference) elimination, hardened multi-layer file uploads (MIME + binary magic-bytes inspection), rate-limited authentication, automated audit logging with state diffing, and strict HTTP security headers.

---

## Table of Contents
- [Executive Overview](#executive-overview)
- [Key Business Features](#key-business-features)
- [Security Architecture & Defensive Engineering](#security-architecture--defensive-engineering)
- [Role-Based Access Control (RBAC) Matrix](#role-based-access-control-rbac-matrix)
- [Technology Stack](#technology-stack)
- [Installation & Quickstart Guide](#installation--quickstart-guide)
- [Pre-Seeded Demo Accounts](#pre-seeded-demo-accounts)
- [Automated Testing & Quality Assurance](#automated-testing--quality-assurance)
- [Project Documentation Hub](#project-documentation-hub)
- [License & Portfolio Contact](#license--portfolio-contact)

---

## Executive Overview

Managing an enterprise workforce requires balancing team agility with stringent data isolation and compliance requirements. SecureOps resolves this challenge through:
1. **Departmental & Organizational Isolation**: Clear boundaries separating Engineering, Human Resources, Finance, and Operations.
2. **Context-Aware Task Workflow**: Delegation, priority classification, and real-time status transitions with comment tracking.
3. **Audited Support Ticket Helpdesk**: Internal/external ticketing threads with polymorphic attachment capabilities.
4. **Forensic Audit Logging**: Immutable activity monitoring tracking actors, IP addresses, browser signatures, and granular JSON state diffs.

---

## Key Business Features

* **Real-Time Dashboards**: Customized widgets and statistical KPIs tailored to the authenticated user's role (Admin, Manager, or Employee).
* **User & Identity Lifecycle Management**: Administrator control to onboard users, assign departments and roles, or immediately suspend active accounts.
* **Task Delegation Engine**: Create, assign, prioritize (`low`, `medium`, `high`, `urgent`), track due dates, and update progress states (`pending`, `in_progress`, `completed`, `cancelled`).
* **Support Ticket Helpdesk**: Ticket categories, priorities, assignment workflows, and threaded communications with internal notes.
* **Secure Attachment Vault**: Upload and download task deliverables and ticket screenshots without exposing server filesystem paths.
* **Notification Center**: User notification feed for task assignments, ticket replies, and account updates.

---

## Security Architecture & Defensive Engineering

SecureOps implements strict defenses aligned with the **OWASP Top 10 (2021)**:

```
[Request] ---> [SecurityHeaders] ---> [VerifyCsrf] ---> [RateLimiter] ---> [Authenticate & ActiveCheck]
                    |
                    v
          [FormRequest Validation] ---> [Policy Gate Check] ---> [Controller / Service]
                                                                        |
                                                                        v
                                                         [AuditLog + Private Storage]
```

### 1. Insecure Direct Object Reference (IDOR) Mitigation (A01:2021)
All data mutations and lookups are guarded by dedicated **Laravel Policies** (`UserPolicy`, `DepartmentPolicy`, `TaskPolicy`, `TicketPolicy`, `AttachmentPolicy`).
* Employees can only view and interact with their own tickets. Attempting to access `/tickets/{id}` belonging to another user results in an immediate **`403 Forbidden`**.
* Department managers can only access records scoped to their own department.
* Attachments verify ownership of the parent entity before serving file bytes.

### 2. Multi-Stage File Upload & RCE Prevention (A08:2021)
Uploading files is among the highest-risk operations in web systems. SecureOps implements a four-stage defense:
1. **Extension Whitelist**: Only safe document/image formats (`pdf`, `png`, `jpg`, `jpeg`, `docx`, `xlsx`, `txt`) are accepted; dangerous extensions (`.php`, `.phtml`, `.exe`, `.sh`, `.bat`) are rejected immediately.
2. **Binary Magic-Bytes Inspection**: Uses PHP's `finfo_file` to inspect the actual binary header of uploaded files, preventing renamed executables or polyglot files from bypassing extension filters.
3. **Isolated Private Storage**: Files are stored under `storage/app/private/attachments/` with randomized UUID filenames, completely outside the public web root (`public/`). Direct URI access is impossible.
4. **No-Sniff Stream Delivery**: Downloads are streamed through an authorized controller using `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff`.

### 3. Brute Force Protection & Credential Defense (A07:2021)
* Authentication endpoints feature a token-bucket rate limiter (`throttle:login`) enforcing a 5-attempt-per-minute threshold. The 6th attempt triggers an immediate **`429 Too Many Requests`** lock.
* Password policies enforce a minimum length of 10 characters, mixed uppercase/lowercase, digits, special symbols, and verify against compromised password databases via HaveIBeenPwned k-Anonymity.

### 4. Active Account Enforcement & Instant Revocation
The custom `EnsureUserIsActive` middleware evaluates account status on every single incoming HTTP request. When an administrator deactivates an employee account, the user's active session is terminated instantaneously.

### 5. SQL Injection & XSS Neutralization (A03:2021)
* **SQLi**: Zero raw unescaped queries. 100% of database access is orchestrated via Eloquent ORM utilizing PDO prepared statements and parameterized bindings.
* **XSS**: Strict Blade template encoding (`{{ $variable }}`) converts all output to harmless HTML entities.

### 6. HTTP Security Hardening Headers (A05:2021)
Every response emitted by SecureOps includes an enterprise-grade header suite:
```http
Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; ...
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

---

## Role-Based Access Control (RBAC) Matrix

| Feature / Capability | Administrator | Department Manager | Employee |
| :--- | :---: | :---: | :---: |
| **System Health & All Dashboards** | Full Access | Department Only | Personal Only |
| **Manage Users & Role Assignment** | Full Access | No Access | No Access |
| **Toggle User Status (Active/Suspended)**| Full Access | No Access | No Access |
| **Manage Departments** | Full Access | View Only | View Only |
| **Create Tasks** | Any Department | Own Department | No Access |
| **Edit / Delete Tasks** | Full Access | Own Department | No Access |
| **Update Task Status** | Full Access | Own Department | Assigned Tasks Only |
| **View Support Tickets** | Global (All Tickets) | Own Department Only | Own Tickets Only |
| **Reply / Resolve Tickets** | Global | Own Department | Own Tickets Only |
| **Delete Tickets** | Full Access | No Access | No Access |
| **Secure Attachment Access** | Global | Dept Tickets/Tasks | Assigned/Owned Only |
| **Forensic Audit Logs Explorer** | Full Access | No Access | No Access |

---

## Technology Stack

* **Backend**: PHP 8.2+, Laravel 11.x
* **Database**: SQLite (Development & Automated CI/CD) / MySQL 8.x (Production)
* **Frontend**: Blade Templating, Bootstrap 5.3, FontAwesome 6
* **Security & Auth**: Laravel Sanctum / Session Guards, Custom Middleware, Bcrypt (Rounds: 12)
* **Testing**: PHPUnit, Laravel Feature Testing Suite

---

## Installation & Quickstart Guide

### Prerequisites
* PHP >= 8.2 with `pdo`, `mbstring`, `openssl`, `tokenizer`, `xml`, `fileinfo` extensions
* Composer >= 2.x
* Node.js >= 18.x & NPM (for asset compilation)

### Step-by-Step Setup

```bash
# 1. Clone the repository
git clone https://github.com/your-username/secure-org-management.git
cd secure-org-management

# 2. Install PHP dependencies
composer install

# 3. Environment configuration
cp .env.example .env

# 4. Generate application encryption key
php artisan key:generate

# 5. Run database migrations and seed realistic demo data
php artisan migrate:fresh --seed

# 6. Build frontend assets
npm install
npm run build

# 7. Start the local development server
php artisan serve
```

The application will be accessible at: **`http://localhost:8000`**

---

## Pre-Seeded Demo Accounts

The database seeder provisions pre-configured accounts for each tier:

| Role | Email | Password | Department | Operational Clearance |
| :--- | :--- | :--- | :--- | :--- |
| **Administrator** | `admin@secureops.local` | `Password123!` | Management | Global System Administration & Audit Logs |
| **Manager** | `manager.eng@secureops.local` | `Password123!` | Engineering | Engineering Team Delegation & Ticket Resolution |
| **Manager** | `manager.hr@secureops.local` | `Password123!` | Human Resources | HR Department Oversight |
| **Employee** | `john.smith@secureops.local` | `Password123!` | Engineering | Assigned Tasks, Personal Tickets, Attachments |
| **Employee** | `sarah.jenkins@secureops.local` | `Password123!` | Engineering | Engineering Tasks & Tickets |
| **Suspended User** | `inactive.user@secureops.local` | `Password123!` | Operations | Inactive Account (Tests Auth Suspension) |

---

## Automated Testing & Quality Assurance

SecureOps includes **42 automated feature and unit tests** asserting zero regressions across authorization, security boundaries, and upload mechanics.

```bash
# Execute the full automated test suite
php artisan test
```

### Test Suite Breakdown

```
PASS  Tests\Unit\ExampleTest (1 test)
PASS  Tests\Feature\AuthTest (14 tests)
  - guest can see login page
  - user can login with correct credentials
  - login fails with wrong password
  - login fails with nonexistent email
  - inactive user cannot login
  - login requires email and password fields
  - login requires valid email format
  - authenticated user can logout
  - unauthenticated user is redirected from dashboard
  - guest can see registration page
  - user can register with valid data
  - registration fails with duplicate email
  - registration fails when passwords do not match
  - login is rate limited after too many attempts (HTTP 429)

PASS  Tests\Feature\TicketAccessTest (10 tests)
  - employee can view own ticket
  - employee cannot view another employees ticket (IDOR Prevention - 403)
  - employee cannot edit another employees ticket (403)
  - employee cannot delete ticket (403)
  - employee cannot post reply to another employees ticket (403)
  - manager can view ticket in own department
  - manager cannot view ticket in other department (403)
  - admin can view any ticket
  - admin can delete any ticket
  - guest cannot access tickets

PASS  Tests\Feature\TaskAuthorizationTest (9 tests)
  - employee can view assigned task
  - employee cannot view unassigned task in other dept (403)
  - employee cannot create task (403)
  - employee can update status of assigned task
  - employee cannot update status of unassigned task (403)
  - employee cannot delete task (403)
  - manager can create task for own department
  - manager cannot update task in other department (403)
  - admin has full access to delete any task

PASS  Tests\Feature\FileUploadSecurityTest (7 tests)
  - valid pdf file can be stored securely
  - dangerous executable extension is blocked (.php - 422)
  - exe extension is blocked (.exe - 422)
  - oversized file is rejected (>5MB - 422)
  - path traversal filenames are sanitized (../../ stripped)
  - unauthorized user cannot download private attachment (403)
  - uploader can download their own attachment

PASS  Tests\Feature\ExampleTest (1 test)
  - application redirects unauthenticated guest to login
```

---

## Project Documentation Hub

Detailed engineering specifications and penetration testing guidelines are available in the [`docs/`](docs/) directory:

* 📐 **[Architecture Overview](docs/architecture/overview.md)**: System design, request lifecycle, service layers, and file security.
* 🗄️ **[Database Schema & ERD](docs/database/schema.md)**: Mermaid ER diagram, table definitions, foreign keys, and indexes.
* 🛡️ **[Security Controls & OWASP Mapping](docs/security/controls.md)**: Threat mitigations, IDOR protection, CSRF, and security headers.
* 🧪 **[Security Testing Guide](docs/testing/security-testing-guide.md)**: Manual and automated pentesting methodology (Burp Suite, OWASP ZAP, cURL).
* 📋 **[Vulnerability Assessment Report](security-report/template.md)**: White-box VAPT report with CVSS scoring and remediation tracking.
* 📸 **[Interface Previews](screenshots/README.md)**: Screen layouts, dashboards, and UI guides.

---

## License & Portfolio Contact

Distributed under the **MIT License**. See `LICENSE` for more information.

Developed as a cybersecurity and enterprise full-stack engineering portfolio demonstration. For technical inquiries, security discussions, or code review walkthroughs, please connect via GitHub.
