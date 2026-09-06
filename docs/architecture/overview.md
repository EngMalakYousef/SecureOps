# Architecture Overview

## 1. System High-Level Architecture

**SecureOps** is an enterprise-grade Organization Management System engineered on modern PHP 8.2+ and Laravel 11. The architecture prioritizes separation of concerns, defensive programming, role-based authorization, and strict compliance with modern web application security benchmarks (OWASP Top 10).

```
                      +------------------------------------------+
                      |         Web Client / Browser             |
                      +------------------------------------------+
                                           |
                                      HTTPS (TLS)
                                           v
+-----------------------------------------------------------------------------------+
|                            HTTP Security Middleware Pipeline                      |
|  1. SecurityHeadersMiddleware (CSP, HSTS, X-Frame-Options, X-Content-Type, etc.)  |
|  2. EncryptCookies / VerifyCsrfToken (CSRF Token Validation)                      |
|  3. RateLimiter (Throttle Login, Password Resets, Critical Actions)               |
|  4. Authenticate (Session Authentication Guard)                                   |
|  5. EnsureUserIsActive (Account Status Check - Suspended/Active)                   |
+-----------------------------------------------------------------------------------+
                                           |
                                           v
                      +------------------------------------------+
                      |       Routing & Form Request Layer       |
                      |   - Strict Type Casting & Regex Rules    |
                      |   - Input Sanitization & Normalization   |
                      +------------------------------------------+
                                           |
                                           v
                      +------------------------------------------+
                      |             Authorization Layer          |
                      |  - Laravel Policy Gate Checks            |
                      |  - Scope-level Tenant & Dept Isolation   |
                      +------------------------------------------+
                                           |
                                           v
                      +------------------------------------------+
                      |             Controller Layer             |
                      |   (Thin Controllers, Resource Handlers)  |
                      +------------------------------------------+
                                           |
                     +---------------------+---------------------+
                     |                                           |
                     v                                           v
    +---------------------------------+         +---------------------------------+
    |          Service Layer          |         |         Audit Logging           |
    |  - FileStorageService (MIME/MB) |         |  - AuditLogService              |
    |  - NotificationService          |         |  - IP, UserAgent, Old/New Diffs |
    +---------------------------------+         +---------------------------------+
                     |                                           |
                     v                                           v
    +-----------------------------------------------------------------------------+
    |                         Eloquent ORM & Data Access Layer                    |
    |       - Parameterized Queries (SQL Injection Prevention)                    |
    |       - Soft Deletes, Strict Model Casts, Mass Assignment Protection        |
    +-----------------------------------------------------------------------------+
                                           |
                                           v
    +-----------------------------------------------------------------------------+
    |                               Data Stores                                   |
    |  - Relational Database (MySQL 8 / SQLite for Tests)                         |
    |  - Secure Isolated Storage (`storage/app/private/attachments/`)             |
    +-----------------------------------------------------------------------------+
```

---

## 2. Core Architectural Components

### 2.1 Presentation & UI Layer
* **Bootstrap 5.3 + FontAwesome**: Provides a responsive, accessible interface with consistent component states, modal dialogs, and badge indicators.
* **Blade Templating**: Strict output escaping (`{{ $variable }}`) enabled across all templates, nullifying stored and reflected Cross-Site Scripting (XSS) vectors.
* **Component Partials**: Standardized alert banners, navigation bars, pagination, and breadcrumbs.

### 2.2 Routing & Middleware Layer
Every request entering the application traverses a sequential security gauntlet:
1. **`SecurityHeadersMiddleware`**: Emits defensive HTTP headers on every response:
   - `Content-Security-Policy`: Disallows untrusted script execution.
   - `X-Frame-Options: SAMEORIGIN`: Prevents UI redressing and clickjacking.
   - `X-Content-Type-Options: nosniff`: Eliminates MIME-confusion exploits.
   - `Strict-Transport-Security`: Enforces encrypted transport.
   - `Referrer-Policy: strict-origin-when-cross-origin`: Restricts referrer data leakage.
2. **`VerifyCsrfToken`**: Cryptographic tokens bound to the user session prevent unauthorized cross-origin requests.
3. **`EnsureUserIsActive`**: Immediately revokes access if an administrator changes a user's status to `inactive` or `suspended`.
4. **Rate Limiting**: Throttles authentication attempts (`throttle:login`, 5 attempts per minute per IP/account) and sensitive endpoints to mitigate credential stuffing and brute force attacks.

### 2.3 Form Request Validation Layer
Incoming user input is never processed directly in controllers. Custom `FormRequest` classes enforce:
* Explicit field whitelist validation.
* Strong type constraints (integers, strings, enums, dates).
* Password entropy rules (minimum 10 characters, mixed casing, numbers, symbols, uncompromised check via HIBP k-Anonymity).
* File upload boundaries (file size maximums, whitelisted extensions, MIME types).

### 2.4 Authorization & Policy Layer
Authorization decisions are handled via Laravel Policies, completely separating business authorization rules from route definitions and controller logic:
* **UserPolicy**: Controls user account lifecycle, status toggling, and role assignments.
* **DepartmentPolicy**: Enforces departmental administrative boundaries.
* **TaskPolicy**: Ensures task viewability and edits are restricted to task creators, departmental managers, or assigned personnel.
* **TicketPolicy**: Eliminates Insecure Direct Object References (IDOR). Employees access solely their own tickets; managers access tickets originating from their department; administrators retain global oversight.
* **AttachmentPolicy**: Controls access to uploaded documents and files, verifying ownership and access rights before serving content.

### 2.5 Service Layer
Complex operations are decoupled into dedicated service classes:
* **`FileStorageService`**:
  - Validates file extensions against a strict whitelist.
  - Inspects file magic bytes using `finfo_file` to prevent MIME-spoofing and executable disguise.
  - Generates cryptographic SHA-256 / UUID-based randomized storage paths.
  - Stores files exclusively in private storage outside `public/` web root.
  - Provides streaming downloads with `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff` to eliminate execution within browser contexts.
* **`AuditLogService`**:
  - Records actionable telemetry on critical events (logins, user status toggling, task reassignments, ticket deletions, attachment downloads).
  - Captures actor ID, target entity, event type, IP address, user agent, and JSON-encoded state diffs.

---

## 3. Role-Based Access Control (RBAC) Matrix

| Feature / Resource | Admin | Department Manager | Employee |
| :--- | :---: | :---: | :---: |
| **System Dashboard** | Full System Metrics | Department Metrics | Personal Task/Ticket Metrics |
| **User Management (Create/Edit/Status)** | Full Access | No Access | No Access |
| **Role Assignment** | Full Access | No Access | No Access |
| **Department Management** | Full Access | View Only | View Only |
| **Create Tasks** | Any Department | Own Department | No Access |
| **Update Task Details** | Full Access | Own Department | No Access |
| **Update Task Status** | Full Access | Own Department | Assigned Tasks Only |
| **Delete Tasks** | Full Access | No Access | No Access |
| **Create Tickets** | Full Access | Full Access | Full Access |
| **View Tickets** | Global (All Tickets) | Own Department Only | Own Created Tickets Only |
| **Reply to Tickets** | Global | Own Department | Own Created Tickets |
| **Delete Tickets** | Full Access | No Access | No Access |
| **Download Attachments** | Global | Related Tickets/Tasks | Owned / Assigned Only |
| **View Audit Logs** | Global (Filterable) | No Access | No Access |

---

## 4. Secure Request Lifecycle Flowchart

```
[User Action]
      |
      v
[TLS Handshake (HTTPS)]
      |
      v
[SecurityHeadersMiddleware]  ---> Appends CSP, HSTS, X-Frame-Options
      |
      v
[VerifyCsrfToken]           ---> Validates CSRF Token (Abort 419 on mismatch)
      |
      v
[RateLimiter]               ---> Checks Token Bucket (Abort 429 on exhaustion)
      |
      v
[Authenticate & ActiveCheck]---> Checks Session & Status (Abort 401/403 if inactive)
      |
      v
[FormRequest Validation]    ---> Validates format, type, magic bytes (Abort 422 on failure)
      |
      v
[Policy Authorization]      ---> Checks resource ownership / role (Abort 403 on IDOR)
      |
      v
[Controller & Service Layer]---> Executes sanitized logic, calls DB via Eloquent ORM
      |
      v
[AuditLog Recording]        ---> Asynchronously or inline records actor, IP, state diff
      |
      v
[Blade View Render]         ---> Strict XSS escaping on all variables
      |
      v
[HTTP 200 Response + Security Headers]
```

---

## 5. Storage & File Security Design

1. **Root Isolation**: Files are stored exclusively under `storage/app/private/attachments/`. This directory is outside the public document root (`public/`), ensuring that no file can be directly accessed via direct URL path traversal or URL guessing.
2. **Obfuscated Filenames**: Stored files are renamed to random cryptographic UUID strings. The original client filename is sanitized and preserved strictly in the database metadata for download attribution.
3. **Execution Prevention**: The web server configuration and application routing enforce that scripts (`.php`, `.phtml`, `.exe`, `.sh`, `.bat`, etc.) cannot be executed by the PHP interpreter if uploaded.
4. **Controlled Streaming**: When an attachment is downloaded, the `AttachmentController` verifies that the current user satisfies `AttachmentPolicy::view`. If permitted, the file is streamed with strict download headers rather than displayed inline.
