# Database Schema & Data Architecture

## 1. Entity-Relationship Diagram (ERD)

```mermaid
erDiagram
    ROLES ||--o{ USERS : "assigned to"
    DEPARTMENTS ||--o{ USERS : "belongs to"
    DEPARTMENTS ||--o| USERS : "managed by"
    DEPARTMENTS ||--o{ TASKS : "scoped to"
    DEPARTMENTS ||--o{ TICKETS : "routed to"
    
    USERS ||--o{ TASKS : "creates (created_by)"
    USERS ||--o{ TASKS : "assigned (assigned_to)"
    USERS ||--o{ TASK_COMMENTS : "authors"
    TASKS ||--o{ TASK_COMMENTS : "contains"
    
    USERS ||--o{ TICKETS : "creates (user_id)"
    USERS ||--o{ TICKETS : "handles (assigned_to)"
    USERS ||--o{ TICKET_REPLIES : "authors"
    TICKETS ||--o{ TICKET_REPLIES : "contains"
    
    USERS ||--o{ ATTACHMENTS : "uploads"
    USERS ||--o{ AUDIT_LOGS : "triggers"
    
    ROLES {
        bigint id PK
        varchar name
        varchar slug UK
        varchar description
        timestamps created_at_updated_at
    }

    DEPARTMENTS {
        bigint id PK
        varchar name
        varchar code UK
        text description
        bigint manager_id FK "nullable"
        timestamps created_at_updated_at
    }

    USERS {
        bigint id PK
        bigint role_id FK
        bigint department_id FK "nullable"
        varchar name
        varchar email UK
        varchar password
        enum status "active, inactive"
        timestamp email_verified_at "nullable"
        varchar remember_token "nullable"
        timestamps created_at_updated_at
    }

    TASKS {
        bigint id PK
        varchar title
        text description "nullable"
        enum priority "low, medium, high, urgent"
        enum status "pending, in_progress, completed, cancelled"
        bigint department_id FK
        bigint created_by FK
        bigint assigned_to FK "nullable"
        date due_date "nullable"
        timestamp completed_at "nullable"
        timestamps created_at_updated_at
    }

    TASK_COMMENTS {
        bigint id PK
        bigint task_id FK
        bigint user_id FK
        text comment
        timestamps created_at_updated_at
    }

    TICKETS {
        bigint id PK
        varchar ticket_number UK
        varchar title
        text description
        varchar category
        enum priority "low, medium, high, urgent"
        enum status "open, in_progress, resolved, closed"
        bigint department_id FK
        bigint user_id FK
        bigint assigned_to FK "nullable"
        timestamp resolved_at "nullable"
        timestamps created_at_updated_at
    }

    TICKET_REPLIES {
        bigint id PK
        bigint ticket_id FK
        bigint user_id FK
        text reply
        boolean is_internal
        timestamps created_at_updated_at
    }

    ATTACHMENTS {
        bigint id PK
        varchar attachable_type
        bigint attachable_id
        bigint user_id FK
        varchar original_name
        varchar stored_name
        varchar file_path
        bigint file_size
        varchar mime_type
        varchar file_hash
        timestamps created_at_updated_at
    }

    AUDIT_LOGS {
        bigint id PK
        bigint user_id FK "nullable"
        varchar event
        varchar auditable_type "nullable"
        bigint auditable_id "nullable"
        json old_values "nullable"
        json new_values "nullable"
        varchar ip_address "nullable"
        text user_agent "nullable"
        timestamps created_at_updated_at
    }
```

---

## 2. Table Structures & Attributes

### 2.1 `roles`
Defines system roles and clearance levels.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `name` (`VARCHAR(50)`): Human-readable name (`Administrator`, `Department Manager`, `Employee`).
* `slug` (`VARCHAR(50)`, Unique): System slug (`admin`, `manager`, `employee`).
* `description` (`VARCHAR(255)`, Nullable): Scope description.
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.2 `departments`
Organizational operational units.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `name` (`VARCHAR(100)`): Department name (`Engineering`, `Human Resources`, `Finance`, `Operations`).
* `code` (`VARCHAR(20)`, Unique): Short departmental prefix code (`ENG`, `HR`, `FIN`, `OPS`).
* `description` (`TEXT`, Nullable): Mission and scope.
* `manager_id` (`BIGINT UNSIGNED`, Nullable, FK -> `users.id`, `ON DELETE SET NULL`): Assigned department head.
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.3 `users`
Principal identity records for authentication and role binding.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `role_id` (`BIGINT UNSIGNED`, FK -> `roles.id`, `ON DELETE RESTRICT`): Linked authorization role.
* `department_id` (`BIGINT UNSIGNED`, Nullable, FK -> `departments.id`, `ON DELETE SET NULL`): Associated department.
* `name` (`VARCHAR(255)`): Full user name.
* `email` (`VARCHAR(255)`, Unique, Indexed): Verified authentication email.
* `password` (`VARCHAR(255)`): Bcrypt hashed secret string (rounds: 12).
* `status` (`ENUM('active', 'inactive')`, Default: `'active'`, Indexed): Account standing. Inactive users are rejected at authentication and mid-session.
* `email_verified_at` (`TIMESTAMP`, Nullable)
* `remember_token` (`VARCHAR(100)`, Nullable)
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.4 `tasks`
Departmental work items and delegation.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `title` (`VARCHAR(255)`): Brief summary of deliverable.
* `description` (`TEXT`, Nullable): Detailed instructions.
* `priority` (`ENUM('low', 'medium', 'high', 'urgent')`, Default: `'medium'`, Indexed)
* `status` (`ENUM('pending', 'in_progress', 'completed', 'cancelled')`, Default: `'pending'`, Indexed)
* `department_id` (`BIGINT UNSIGNED`, FK -> `departments.id`, `ON DELETE CASCADE`)
* `created_by` (`BIGINT UNSIGNED`, FK -> `users.id`, `ON DELETE CASCADE`)
* `assigned_to` (`BIGINT UNSIGNED`, Nullable, FK -> `users.id`, `ON DELETE SET NULL`)
* `due_date` (`DATE`, Nullable, Indexed)
* `completed_at` (`TIMESTAMP`, Nullable)
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.5 `task_comments`
Discussion logs and updates on tasks.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `task_id` (`BIGINT UNSIGNED`, FK -> `tasks.id`, `ON DELETE CASCADE`)
* `user_id` (`BIGINT UNSIGNED`, FK -> `users.id`, `ON DELETE CASCADE`)
* `comment` (`TEXT`): User update.
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.6 `tickets`
Support and issue-tracking records with access controls.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `ticket_number` (`VARCHAR(30)`, Unique, Indexed): Formatted reference ID (e.g. `TCK-2026-ABCD`).
* `title` (`VARCHAR(255)`): Subject line.
* `description` (`TEXT`): Initial problem statement.
* `category` (`VARCHAR(50)`, Indexed): Technical, Billing, Access, Hardware, etc.
* `priority` (`ENUM('low', 'medium', 'high', 'urgent')`, Default: `'medium'`, Indexed)
* `status` (`ENUM('open', 'in_progress', 'resolved', 'closed')`, Default: `'open'`, Indexed)
* `department_id` (`BIGINT UNSIGNED`, FK -> `departments.id`, `ON DELETE CASCADE`)
* `user_id` (`BIGINT UNSIGNED`, FK -> `users.id`, `ON DELETE CASCADE`): Ticket creator/owner.
* `assigned_to` (`BIGINT UNSIGNED`, Nullable, FK -> `users.id`, `ON DELETE SET NULL`): Assigned staff responder.
* `resolved_at` (`TIMESTAMP`, Nullable)
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.7 `ticket_replies`
Responses and correspondence thread on support tickets.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `ticket_id` (`BIGINT UNSIGNED`, FK -> `tickets.id`, `ON DELETE CASCADE`)
* `user_id` (`BIGINT UNSIGNED`, FK -> `users.id`, `ON DELETE CASCADE`)
* `reply` (`TEXT`): Response body.
* `is_internal` (`BOOLEAN`, Default: `false`): Internal team notes invisible to standard employees.
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.8 `attachments`
Polymorphic secure file metadata records.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `attachable_type` (`VARCHAR(255)`, Indexed): Polymorphic model class (`App\Models\Ticket`, `App\Models\Task`).
* `attachable_id` (`BIGINT UNSIGNED`, Indexed): Polymorphic primary key ID.
* `user_id` (`BIGINT UNSIGNED`, FK -> `users.id`, `ON DELETE CASCADE`): Uploader.
* `original_name` (`VARCHAR(255)`): Original client filename (sanitized before storage).
* `stored_name` (`VARCHAR(255)`, Unique): Cryptographic random filename on disk.
* `file_path` (`VARCHAR(255)`): Internal private path (`private/attachments/UUID.ext`).
* `file_size` (`BIGINT UNSIGNED`): Size in bytes.
* `mime_type` (`VARCHAR(100)`): Verified MIME type.
* `file_hash` (`VARCHAR(64)`): SHA-256 integrity checksum.
* `created_at`, `updated_at` (`TIMESTAMP`)

### 2.9 `audit_logs`
Immutable forensic audit trail.
* `id` (`BIGINT UNSIGNED`, PK, Auto-increment)
* `user_id` (`BIGINT UNSIGNED`, Nullable, FK -> `users.id`, `ON DELETE SET NULL`): Actor who initiated the action.
* `event` (`VARCHAR(100)`, Indexed): Event name (`auth.login`, `auth.logout`, `user.status_toggled`, `ticket.deleted`, etc.).
* `auditable_type` (`VARCHAR(255)`, Nullable, Indexed): Target model class.
* `auditable_id` (`BIGINT UNSIGNED`, Nullable, Indexed): Target model ID.
* `old_values` (`JSON`, Nullable): State before change.
* `new_values` (`JSON`, Nullable): State after change.
* `ip_address` (`VARCHAR(45)`, Nullable, Indexed): Client IPv4 or IPv6 address.
* `user_agent` (`TEXT`, Nullable): Client browser user agent string.
* `created_at`, `updated_at` (`TIMESTAMP`)

---

## 3. Database Constraints & Integrity Rules

1. **Foreign Key Integrity**:
   - Deleting a department cascades down to its internal tasks and tickets, preventing orphaned records.
   - Deleting a user sets `assigned_to` and `manager_id` to `NULL` to maintain operational history without integrity violations.
   - Roles cannot be deleted (`ON DELETE RESTRICT`) while assigned users exist.
2. **Polymorphic Indexing**:
   - `attachments` table features a composite index `(attachable_type, attachable_id)` for high-performance polymorphic lookups.
3. **Audit Immutability**:
   - The application provides no update or delete routes for `audit_logs`. The log is append-only by design.
