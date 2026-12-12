# Student Complaints & Suggestions Management System

CS382 Object Oriented Web Development — Utility and Productive Web Application.

A single page application (SPA) where students submit complaints and suggestions,
college staff respond to the requests assigned to them, and the system administrator
manages users, categories, assignments and reports.

| Layer | Technology |
|---|---|
| Front end | React 18 SPA + jQuery (selected effects), JavaScript OOP classes |
| Client–server | `RequestManager` class: `fetch()` with JSON |
| Back end | PHP 8 OOP, `CRFMiddleware` (authentication, roles, CSRF token) |
| Database | MySQL, accessed only through PDO prepared statements |

**No external API and no internet connection are needed.** React, ReactDOM, Babel and
jQuery are stored inside the project in `frontend/vendor/`.

## Roles

| Role | What the role can do |
|---|---|
| Student | Register with a college student ID, log in, submit complaints and suggestions, track them in My Requests, edit or delete while Submitted, read staff responses, rate resolved complaints, edit profile |
| College Staff | See assigned requests, change complaint priority, change status, add responses, mark as resolved, see own statistics |
| System Administrator | Manage students and college staff, manage categories, assign requests, see all requests, view reports, change system settings |

## Setup (Laragon)

1. Copy the project folder to `C:\laragon\www\student-complaints-suggestions-system`.
2. Start Apache and MySQL in Laragon.
3. In phpMyAdmin, import `database/student_feedback.sql`.
   - If an older version of the database already exists, either drop it and import again,
     or run the migrations in order: `002_rename_to_student_id.sql`, then
     `003_student_number_and_settings.sql`.
4. Open `http://localhost/student-complaints-suggestions-system/backend/setup/create_admin.php`
   and create the first System Administrator.
5. Open `http://localhost/student-complaints-suggestions-system/` and log in as the administrator.
6. In **Manage College Staff**, create a staff account.
7. Students create their own accounts with **Register** on the login page (Student ID required),
   or the administrator adds them in **Manage Students**.
8. Before final use, delete or disable `backend/setup/create_admin.php`.

`student_feedback.sql` creates no accounts; only the six default categories are inserted.

## Test accounts

For testing and the presentation, also import **`database/demo_data.sql`** after
`student_feedback.sql` (step 3). It creates these accounts and two sample requests
from Lama that are assigned to Noura. With it, steps 4 to 7 above are not needed.

| Role | Name | Email | Password | Student ID |
|---|---|---|---|---|
| System Administrator | Admin | admin@yic.edu.sa | Admin1234 | — |
| College Staff | Sara Alharbi | sara@yic.edu.sa | Staff1234 | — |
| College Staff | Noura Alotaibi | noura@yic.edu.sa | Staff1234 | — |
| Student | Reem Mohammed | reem@yic.edu.sa | Stud1234 | S20230001 |
| Student | Lama Ahmed | lama@yic.edu.sa | Stud1234 | S20230002 |

Do not import `demo_data.sql` on a real system.

## Demo script

1. Register as a student, log in and submit a complaint (status: Submitted).
2. Log in as the administrator and assign the complaint to a staff member (status: Assigned).
3. Log in as that staff member, open it with **Manage**, add a response and click **Mark as Resolved**.
4. Back as the student, open **View Responses**, open the complaint and rate it 1–5.

## System Settings (administrator)

| Setting | Effect |
|---|---|
| College name | Shown on the login page and in the sidebar |
| Allow student registration | When off, the Register link is hidden and `register.php` refuses new accounts (403) |
| Most open requests per student | A student with this many open requests cannot submit another one (409). 0 = no limit |

Stored in the `SETTINGS` table (key / value) and handled by the `Setting` class.

## The four PDO steps

Every database method in `backend/classes/` follows the same four steps:

```php
// Step 1 - Connect: $this->pdo comes from Database::connect() (passed to every Model)
$stmt = $this->pdo->prepare('DELETE FROM COMPLAINTS
                             WHERE ComplaintID = :id AND StudentID = :student
                               AND Status = \'Submitted\'');      // Step 2 - Prepare
$stmt->bindValue(':id', $complaintId, PDO::PARAM_INT);            // Step 3 - Bind
$stmt->bindValue(':student', $studentId, PDO::PARAM_INT);
$stmt->execute();                                                 // Step 4 - Execute
return $stmt->rowCount() > 0;
```

Endpoints never write SQL; they check access, validate input and call one class method.

## Project structure

```
index.html                  SPA entry page (loads local libraries and the scripts in order)
frontend/
  vendor/                   React, ReactDOM, Babel, jQuery (local copies)
  css/styles.css
  src/
    classes/                JavaScript OOP: User, Student, Staff, Administrator,
                            StudentRequest, Complaint, Suggestion, Category, Dashboard, UiEffects
    services/               RequestManager (all JavaScript -> PHP requests)
    components/             Layout and shared components (tables, charts, messages)
    pages/                  auth/, student/, staff/, admin/, Profile
    app.js                  App: session check and page switching
backend/
  config/                   config.php (JSON, session, autoload), database.php (PDO step 1)
  classes/                  PHP OOP: Model (abstract), Database, User, Student, Staff,
                            Administrator, Complaint, Suggestion, Category, Response,
                            Assignment, Analytics, RequestType, Setting
  middleware/               CRFMiddleware: login, role and CSRF token checks
  auth/ complaints/ suggestions/ responses/ staff/ administrator/ categories/ settings/   endpoints
  setup/create_admin.php    one-time first administrator page
database/
  student_feedback.sql      schema + default categories
  migrations/               upgrades for databases imported from older versions
```

## OOP summary

| Principle | PHP | JavaScript |
|---|---|---|
| Encapsulation | `protected PDO $pdo` in `Model`; private helpers | `#id`, `#name`, `#status`, `#priority`, `#token` with getters |
| Inheritance | `Student`, `Staff`, `Administrator` extend `User`; all models extend `Model` | `Student`, `Staff`, `Administrator` extend `User`; `Complaint`, `Suggestion` extend `StudentRequest` |
| Polymorphism | `getRoleLabel()` overridden; `User::forRole()` returns the right subclass | `getRoleLabel()`, `getMenu()`, `getTypeLabel()`, `canRate()` overridden; `User.fromData()` |
| Abstraction | `abstract class Model`; endpoints call methods, never SQL | `RequestManager` hides `fetch()`, headers and the token |

## Security

| Threat | Protection |
|---|---|
| Stolen passwords | `password_hash()` / `password_verify()` |
| SQL injection | PDO prepared statements with `bindValue()`; emulated prepares are off |
| CSRF ("CRF") | 32-byte random token per session, sent in the `X-CRF-Token` header, checked with `hash_equals()` on every request that changes data |
| XSS | React escapes all output |
| Session fixation | `session_regenerate_id(true)` at login; cookie is HttpOnly and SameSite=Strict |
| Access control | `requireRole()` on every protected endpoint; ownership (`StudentID`) and assignment (`AssignedStaffID`) checked inside SQL; deactivated accounts are signed out on the next request |

## Tests run (MariaDB 10.11 / PHP 8.3)

| Test | Expected | Result |
|---|---|---|
| Register with an email already used | 409 "This email is already registered." | Pass |
| Submit a complaint with a category that does not exist | 422, nothing saved | Pass |
| Delete or update a complaint without the CRF token | 419, nothing changed | Pass |
| Student deletes another student's complaint | 409, nothing deleted | Pass |
| Student opens an administrator endpoint | 403 "Access denied." | Pass |
| Student edits a complaint after it was assigned | 409, only Submitted can change | Pass |
| Staff sets a status back to Submitted | 422 "Invalid status." | Pass |
| Rate a complaint that is not resolved | 409 | Pass |
| Rating outside 1–5 | 422 | Pass |
| Student opens another student's complaint details | 404 | Pass |
| Assign a request to a non-staff account | 422 "Invalid staff member." | Pass |
| Deactivated user with an open session | 401 on the next request | Pass |
| Delete a category that is in use | 409 | Pass |
| Register without a student ID, or with an invalid one | 422 | Pass |
| Register with a student ID already used | 409 "This student ID is already registered." | Pass |
| Register while registration is turned off in settings | 403 | Pass |
| Student opens System Settings endpoint | 403 | Pass |
| Submit a request above the open-requests limit | 409 | Pass |
| Full demo script in the browser, all three roles | No JavaScript errors, no external requests | Pass |

## Out of scope (future work)

Forgot password by email (needs an email/SMTP service), remember-me login, file attachments
on requests, and a profile photo.
