# Security Testing & Penetration Testing Guide

This guide provides practical methodologies for conducting automated and manual security testing on **SecureOps** using industry-standard penetration testing tools (Burp Suite, OWASP ZAP, Postman, and cURL).

---

## 1. Automated Test Suite (CI/CD Pipeline)

SecureOps includes a purpose-built automated test suite covering all critical security vectors:

```bash
# Execute the complete automated test suite
php artisan test
```

### 1.1 Test Suite Structure
* **`tests/Feature/AuthTest.php`** (14 tests):
  - Valid and invalid login attempts.
  - Verification that inactive/suspended users cannot authenticate.
  - Rate limiting verification (5 failed attempts trigger HTTP 429).
  - CSRF token presence on auth routes.
  - Strong password requirements validation.
* **`tests/Feature/TicketAccessTest.php`** (10 tests):
  - IDOR prevention: Employee A cannot view Ticket B (`HTTP 403`).
  - Cross-department isolation: Manager from Dept A cannot access tickets in Dept B (`HTTP 403`).
  - Reply isolation: Unauthorized users cannot inject replies into other tickets.
  - Administrative oversight verification.
* **`tests/Feature/TaskAuthorizationTest.php`** (9 tests):
  - Employees cannot view or modify unassigned tasks in other departments.
  - Employees cannot create or delete tasks (`HTTP 403`).
  - Employees can only update the status of tasks assigned directly to them.
* **`tests/Feature/FileUploadSecurityTest.php`** (7 tests):
  - Blocking executable extensions (`.php`, `.phtml`, `.exe`, `.sh`).
  - Enforcement of file size limits (5MB maximum).
  - Path traversal sanitization in file metadata.
  - IDOR protection on attachment download endpoints (`GET /attachments/{id}/download`).
  - Verification of `Content-Disposition: attachment` and `X-Content-Type-Options: nosniff` headers.

---

## 2. Manual Penetration Testing Workflows

### 2.1 Testing Insecure Direct Object References (IDOR)

#### Scenario: Unauthorized Ticket Access
1. **Setup**: Authenticate as Employee A (`john.smith@secureops.local` / `Password123!`).
2. **Action**: Identify Employee A's created ticket ID (e.g. `GET /tickets/1`).
3. **Attack**: In Burp Suite Repeater or browser address bar, increment the resource ID:
   ```http
   GET /tickets/2 HTTP/1.1
   Host: localhost:8000
   Cookie: secureops_session=...
   ```
4. **Expected Result**: The server MUST respond with **`403 Forbidden`** with an error page explaining that access is unauthorized. No confidential ticket information or customer data may leak in the response body.

#### Scenario: Attachment Download IDOR
1. **Setup**: Note an attachment ID associated with another employee's private ticket (e.g. ID `5`).
2. **Attack**:
   ```http
   GET /attachments/5/download HTTP/1.1
   Host: localhost:8000
   Cookie: [Employee A Session]
   ```
3. **Expected Result**: **`403 Forbidden`**. The file streaming pipeline must refuse to read or output the file bytes.

---

### 2.2 File Upload & Remote Code Execution (RCE) Fuzzing

#### Test 1: Direct Web Shell Upload
* **Payload**: `shell.php`
  ```php
  <?php system($_GET['cmd']); ?>
  ```
* **Attack**: Submit the file via the ticket attachment form.
* **Expected Result**: **`422 Unprocessable Content`**. The validator rejects the file extension immediately (`The file field must be a file of type: pdf, png, jpg, jpeg, docx, xlsx, txt`).

#### Test 2: Extension Tampering & Null Byte Injection
* **Payloads**:
  - `shell.php.jpg`
  - `shell.php%00.jpg`
  - `shell.phtml`
  - `shell.phar`
* **Expected Result**: The validator inspects the final extension and the MIME type. Even if named `shell.php.jpg`, the magic-bytes inspector (`finfo_file`) detects that the file does not match a valid JPEG image structure and rejects the file.

#### Test 3: Path Traversal in Filename
* **Payload**: `../../../../etc/passwd.pdf`
* **Expected Result**: The application strips relative path traversal sequences (`../`) before persisting the original filename, and writes the file to disk using a cryptographically generated UUID (e.g. `a1b2c3d4-e5f6-7890.pdf`), completely preventing arbitrary filesystem overwrites.

---

### 2.3 Cross-Site Request Forgery (CSRF) Testing

#### Scenario: Forged Task Status Update
1. Create a third-party malicious HTML page:
   ```html
   <html>
     <body>
       <form id="csrfForm" action="http://localhost:8000/tasks/1/status" method="POST">
         <input type="hidden" name="_method" value="PATCH">
         <input type="hidden" name="status" value="completed">
       </form>
       <script>document.getElementById('csrfForm').submit();</script>
     </body>
   </html>
   ```
2. Open the page in an authenticated user's browser.
3. **Expected Result**: The request is intercepted by Laravel's `VerifyCsrfToken` middleware and returns **`419 Page Expired`**. The state change is blocked.

---

### 2.4 Brute Force & Rate Limiting Fuzzing

#### Attack Methodology:
1. Configure Burp Suite Intruder targeting `POST /login`.
2. Set payload on the `password` field with 10 dictionary passwords.
3. Fire the intruder attack rapidly against `john.smith@secureops.local`.
4. **Expected Result**:
   - Requests 1 to 5 return `302 Redirect` (with validation errors) or `422`.
   - Request 6 and onwards immediately return **`429 Too Many Requests`** with a `Retry-After` header.

---

### 2.5 Cross-Site Scripting (XSS) Testing

#### Payloads Tested:
* `<script>alert(document.cookie)</script>`
* `"><img src=x onerror=alert(1)>`
* `javascript:alert('XSS')`

#### Injection Surfaces:
* User profile name & bio.
* Task titles, descriptions, and comments.
* Ticket subjects, descriptions, and replies.

#### Expected Result:
Blade's auto-escaping compiles `{{ $ticket->title }}` to `e($ticket->title)` (utilizing `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`). Payloads are rendered as harmless text literals in the DOM:
```html
&lt;script&gt;alert(document.cookie)&lt;/script&gt;
```
No JavaScript execution occurs.

---

### 2.6 Security Headers Audit

Use cURL or browser DevTools Network tab to inspect the HTTP headers on any response:

```bash
curl -I http://localhost:8000/login
```

**Verified Output**:
```http
HTTP/1.1 200 OK
Content-Security-Policy: default-src 'self'; ...
X-Frame-Options: SAMEORIGIN
X-Content-Type-Options: nosniff
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Permissions-Policy: camera=(), microphone=(), geolocation=()
```
