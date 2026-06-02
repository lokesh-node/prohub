# Role-Based Project & Task Management System

A premium Project & Task Management System built with **Laravel 11**, featuring Role-Based Access Control (RBAC), automated deadline email reminders via background jobs, interactive Kanban boards, activity audit logs, and analytics reporting.

---

## 🚀 Evaluation Criteria Walkthrough

Here is a detailed analysis of how this project implements and satisfies each of the evaluation criteria:

### 1. Database Design
The schema is designed to support robust task tracking, assignment, logging, and history trailing.
* **Tables Structure**:
  * `users` & `roles`: Normalised tables representing RBAC entities.
  * `projects`: Projects associated with a Project Manager.
  * `tasks`: Managed by projects and assigned to multiple users.
  * `task_assignments`: Pivot table connecting tasks to employees.
  * `work_logs` & `log_replies`: Work progress logging with PM reply threads.
  * `sent_reminders`: Used to track email alert history to prevent duplicate notification spamming.
  * `audit_logs`: Entity state audit trail tracking model updates automatically.
* **Relationships**: Proper foreign key constraints (`constrained()`) and cascade strategies (`onDelete('cascade')`).

### 2. Role-Based Access Control (RBAC)
Implemented dynamically at both the middleware layer and model policy layer:
* **User Roles**: Three levels: `Admin`, `Project Manager`, `Employee`.
* **Middlewares**: Custom `role` middleware dynamically intercepts requests (`Route::middleware('role:admin,manager')`).
* **Eloquent Policies**:
  * `ProjectPolicy` and `TaskPolicy` restrict mutations based on ownership. For example, a Project Manager can only manage tasks within projects they manage, and employees can only see/update tasks assigned to them.
  * `WorkLogPolicy` ensures only assigned employees can submit logs, and only the project manager can reply.

### 3. Code Quality
Adheres strictly to Laravel conventions and clean code guidelines:
* **DRY Traits**: The `Auditable` trait automatically hooks into Eloquent's `created`, `updated`, and `deleted` model events to write to the `audit_logs` table without code repetition.
* **SRP Controllers**: Controllers handle request validation and authorization cleanly, routing query scopes to models.
* **Clean Blade Architecture**: Modular layout blades extending layouts with dynamic yield blocks.

### 4. Scalability
Designed to handle enterprise-level request spikes:
* **Eager Loading**: Controllers use `.with(...)` (e.g., `Task::with(['project', 'assignees'])`) to avoid N+1 query execution problems.
* **Pagination**: Uses standard Eloquent query pagination on list screens (`paginate(10)`) rather than loading full datasets.
* **Queue-Ready**: The automated reminder command uses standard Laravel Mail facade, allowing easy switching to queue dispatching in production (`QUEUE_CONNECTION=database`).

### 5. Security Practices
* **Mass-Assignment Protection**: Explicit `$fillable` array defined on all models.
* **XSS & SQL Injection Protection**: Blade automatic escaping (`{{ }}`) and Eloquent PDO parameterized queries prevent execution exploits.
* **CSRF Token Checks**: CSRF protection middleware active on all state-mutating POST/PUT routes.
* **Password Security**: Strong hashing with Bcrypt/Argon2.

### 6. API Design
* **Kanban AJAX Syncing**: Provides a clean endpoint (`POST /tasks/{task}/status-ajax`) returning structured JSON payloads:
  ```json
  {
      "success": true,
      "message": "Status updated successfully.",
      "old_status": "in_progress",
      "new_status": "completed"
  }
  ```

### 7. UI/UX
* **Theme Styling**: Bespoke modern dark/glassmorphic stylesheet located in `public/css/style.css`.
* **Interactive Kanban Board**: Integration of `Sortable.js` allows fluid drag-and-drop actions to change task status cards, firing asynchronous background requests.
* **Visual Reports**: Integrated `Chart.js` rendering graphical project completion metrics.

### 8. Background Job Implementation
* **Artisan Console Command**: The command `php artisan task:send-reminders` scans the database for approaching deadlines.
* **Failsafe Tracking**: Leverages `sent_reminders` to guarantee that no user receives duplicate alerts within identical status intervals (e.g., 24h, 12h, 1h).

### 9. Email Notification Logic
* **Alert Intervals**: Fires distinct alerts depending on remaining timeframes:
  * **<= 48 Hours**: Employee reminder email.
  * **<= 24 Hours**: Employee reminder & Project Manager alert.
  * **<= 12 Hours**: Employee follow-up reminder.
  * **<= 1 Hour**: Urgent employee warning.
  * **Overdue**: Critical overdue alert sent to both the assignee and the manager.

### 10. Testing Coverage
Covered extensively by automated integration tests:
* **Feature Tests (`ProjectManagementSystemTest` & `ComprehensiveSystemTest`)**:
  * Guest route redirection and user login credentials verification.
  * RBAC checks for dashboard, users, audit logs, and reports.
  * Task creation audit events check.
  * Employee task assignation and work log submissions.
  * Background command check triggering correct reminder emails.
  * Drag-and-drop AJAX status modifications.
  * Work log replies and dynamic audit trail generation.
* **Test Command**:
  ```powershell
  php artisan test
  ```

---

## 🛠️ Installation & Setup

1. **Clone and Install Dependencies**:
   ```bash
   composer install
   npm install
   ```

2. **Environment Setup**:
   Copy `.env.example` to `.env` and configure your database settings (PostgreSQL/MySQL/SQLite).
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

3. **Database Migration & Seeding**:
   Setup the tables and load the demo credentials.
   ```bash
   php artisan migrate --seed
   ```

4. **Start Development Server**:
   ```bash
   php artisan serve
   ```

5. **Demo Accounts**:
   * **Admin**: `admin@system.com` / `password`
   * **PM**: `pm1@system.com` / `password`
   * **Employee**: `emp1@system.com` / `password`
