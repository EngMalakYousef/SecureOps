# Application Screenshots & Interface Previews

This directory contains visual documentation and UI previews of the **SecureOps** Organization Management System.

---

## Key Interface Previews

### 1. Dashboard (`/dashboard`)
* **Admin View**: Displays real-time metrics across all departments, active users, pending tasks, open support tickets, recent audit logs, and system health status.
* **Manager View**: Focused on the manager's assigned department, showing team velocity, department tickets, and pending tasks.
* **Employee View**: Personal workspace showing assigned tasks, created tickets, and recent activity updates.

### 2. User & Access Control Management (`/users`)
* **User Directory**: Searchable, filterable list of all employees with their department, role, and account status (`active` / `inactive`).
* **Status Toggle**: Instant single-click activation/deactivation with real-time audit logging.
* **Role Assignment**: RBAC assignment between Administrator, Department Manager, and Employee.

### 3. Department Workspace (`/departments`)
* **Department Grid**: Visual cards for Engineering, Human Resources, Finance, and Operations.
* **Department Detail**: Overview of department head, member roster, and active projects.

### 4. Task Management (`/tasks`)
* **Task Kanban & Table Views**: Filter by status (`pending`, `in_progress`, `completed`, `cancelled`) and priority (`low`, `medium`, `high`, `urgent`).
* **Task Detail View**: Task requirements, assignees, due dates, file attachments, and discussion timeline.
* **Status Updates**: Streamlined status update form accessible to assigned staff members and managers.

### 5. Support Tickets & Issue Tracking (`/tickets`)
* **Ticket Queue**: Filterable by category, status, priority, and department.
* **Ticket Detail & Thread**: Communication history between employee and support team, internal notes toggle, and secure attachment downloads.
* **IDOR Protection in Action**: Visual feedback when attempting unauthorized access across department boundaries.

### 6. Audit Log Explorer (`/audit-logs`)
* **Forensic Activity Feed**: Timestamp, Actor name, Event type (`auth.login`, `ticket.deleted`, etc.), Target Model, IP Address, User-Agent, and detailed JSON diff of modified attributes.

### 7. Profile & Security Center (`/profile`)
* **Account Info**: Update personal details.
* **Security Settings**: Password change form with entropy indicators and breach detection confirmation.

---

## Generating Live Screenshots Locally

To launch the application locally and capture live screenshots:

```bash
# Start the local development server
php artisan serve
```

Access `http://localhost:8000` and sign in with the pre-seeded demo accounts:
* **Admin**: `admin@secureops.local` / `Password123!`
* **Manager**: `manager.eng@secureops.local` / `Password123!`
* **Employee**: `john.smith@secureops.local` / `Password123!`
