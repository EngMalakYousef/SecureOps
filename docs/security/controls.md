# Security Controls & Threat Mitigations

**SecureOps** implements an end-to-end defense-in-depth model aligned with the **OWASP Top 10 (2021)** framework and industry best practices for enterprise web application security.

---

## 1. OWASP Top 10 Mapping & Implemented Controls

| OWASP Category | Threat Description | SecureOps Technical Control | Code Reference |
| :--- | :--- | :--- | :--- |
| **A01: Broken Access Control** | Unauthorized resource tampering, IDOR, privilege escalation. | Laravel Policies with strict role & department scoping on all CRUD operations. Route middleware verifying active status. | `App\Policies\*`<br>`App\Http\Middleware\EnsureUserIsActive` |
| **A02: Cryptographic Failures** | Credential theft, plaintext storage, weak hashing. | Bcrypt hashing (rounds: 12), SHA-256 file integrity hashing, HSTS header enforcement, secure session cookie encryption. | `config/hashing.php`<br>`App\Services\FileStorageService` |
| **A03: Injection** | SQL Injection, Cross-Site Scripting (XSS), Command Injection. | Eloquent ORM parameterized queries (zero raw SQL queries), Blade output encoding `{{ }}`, strict filename regex sanitization. | `App\Http\Controllers\*`<br>`resources/views/**/*.blade.php` |
| **A04: Insecure Design** | Absence of security boundaries, unrestricted operations. | Least-privilege role matrix, departmental data isolation, rate limiting on critical workflows. | `app/Http/Requests/*`<br>`routes/web.php` |
| **A05: Security Misconfiguration** | Missing security headers, exposed sensitive files, default errors. | Custom `SecurityHeadersMiddleware` (CSP, X-Frame-Options, X-Content-Type-Options, Referrer-Policy, Permissions-Policy), debug disabled in production. | `App\Http\Middleware\SecurityHeadersMiddleware` |
| **A07: Identification & Auth Failures** | Brute-force attacks, credential stuffing, weak passwords. | Strict rate limiting (`throttle:login` - 5 attempts/min), NIST-compliant password rules (mixed casing, numbers, symbols, uncompromised check). | `App\Http\Requests\Auth\LoginRequest`<br>`App\Http\Requests\Auth\RegisterRequest` |
| **A08: Software & Data Integrity Failures** | File upload abuse, malicious PHP execution, polyglots. | Two-stage file validation: extension whitelist + MIME inspection + magic-bytes verification via `finfo`. Randomized UUID file storage outside public web root. | `App\Services\FileStorageService` |
| **A09: Security Logging & Monitoring Failures** | Undetected breaches, lack of auditability. | Immutable audit log capturing actor ID, event name, target entity, client IP, User-Agent, and before/after state diffs. | `App\Services\AuditLogService`<br>`App\Models\AuditLog` |
| **A10: Server-Side Request Forgery (SSRF)** | Malicious internal network queries. | The application does not fetch unvetted remote URLs or user-supplied network endpoints. | Architecture design |

---

## 2. In-Depth Defensive Mechanisms

### 2.1 Insecure Direct Object Reference (IDOR) Defense
IDOR vulnerabilities occur when an application provides direct access to objects based on user-supplied input without proper authorization checks.

**Mitigation in SecureOps**:
* Every single resource controller action resolves model bindings and immediately passes the model through `$this->authorize('action', $model)`.
* **Ticket Scoping**:
  - Regular employees can only view tickets where `ticket.user_id === auth.id`. An attempt to view `GET /tickets/99` returns `403 Forbidden`.
  - Managers can only view tickets belonging to their own department (`ticket.department_id === auth.user.department_id`).
  - Admins possess global supervisory access.
* **Task Scoping**:
  - Employees can only update the status of tasks explicitly assigned to them (`task.assigned_to === auth.id`).
  - Employees cannot view tasks in other departments or tasks outside their assignments.
* **Attachment Downloads**:
  - `GET /attachments/{attachment}/download` verifies via `AttachmentPolicy::view` that the requesting user owns the attachment or has clearance to the parent ticket/task before serving a single byte.

### 2.2 Cross-Site Request Forgery (CSRF) Prevention
* Every state-changing HTTP request (`POST`, `PUT`, `PATCH`, `DELETE`) is guarded by Laravel's `VerifyCsrfToken` middleware.
* Blade templates strictly incorporate `@csrf` hidden inputs within forms.
* AJAX endpoints transmit the `X-CSRF-TOKEN` request header extracted from the meta tag `<meta name="csrf-token" content="{{ csrf_token() }}">`.
* Session cookies use `SameSite=Lax` and `HttpOnly` flags to prevent token theft via third-party contexts.

### 2.3 File Upload Security & RCE Mitigation
File upload vulnerabilities are one of the most severe attack vectors in web applications, often resulting in Remote Code Execution (RCE). SecureOps defends against this using a **four-layer defense**:

1. **Extension Whitelist**: Only non-executable document and image formats are permitted (`pdf`, `png`, `jpg`, `jpeg`, `docx`, `xlsx`, `txt`). Any attempt to upload `.php`, `.phtml`, `.phar`, `.exe`, `.sh`, `.bat`, `.js`, `.svg` (which can contain embedded XSS) is rejected.
2. **True Magic-Bytes Verification**: Extensions and client MIME headers can be easily spoofed. SecureOps uses PHP's `finfo_file(FILEINFO_MIME_TYPE, $file->getRealPath())` to inspect the binary magic headers of the file, verifying that a `.pdf` file genuinely begins with `%PDF-` and an image with corresponding image headers.
3. **Storage Isolation Outside Web Root**: Files are never placed in `public/`. They are stored in `storage/app/private/attachments/`. Direct HTTP requests to file paths cannot be routed by Nginx/Apache to the file system.
4. **Content-Disposition & No-Sniff Streaming**: When an authorized user downloads an attachment, the server responds with:
   ```http
   Content-Disposition: attachment; filename="sanitized_name.pdf"
   X-Content-Type-Options: nosniff
   ```
   This prevents browsers from executing embedded HTML or SVG scripts inside the application's origin.

### 2.4 Brute Force & Rate Limiting Controls
* **Authentication Throttling**: The login endpoint is protected by a dedicated token-bucket rate limiter (`throttle:login`), limiting failed attempts to 5 per minute per IP and email combination.
* **Lockout Response**: Upon hitting the limit, the server responds with an HTTP `429 Too Many Requests` status code and a clear user message specifying how many seconds remain before login can be retried.

### 2.5 HTTP Security Headers
All responses emitted by the application pass through `SecurityHeadersMiddleware`, applying:

```http
Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com; font-src 'self' https://cdnjs.cloudflare.com; img-src 'self' data:; connect-src 'self';
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

### 2.6 Active Account Enforcement
* When an administrator marks an employee as `inactive` (e.g. employee departure or security suspension), the `EnsureUserIsActive` middleware intercepts all active sessions on their next request, invalidates the session, and redirects to the login screen with an account suspension notice.
* The login handler independently checks `'status' => 'active'` before attempting credential verification.
