# Changes in this version

Changes made to align the code with the Phase 1 design and the CS382 project requirements.

## Matches the Phase 1 design again

| Phase 1 design | Before | Now |
|---|---|---|
| ER diagram: `StudentID` | `CustomerID` | `StudentID` in COMPLAINTS, SUGGESTIONS, RATINGS |
| Priority Low / Medium / High | Low / Medium / High / Critical | Low / Medium / High |
| Student menu: My Requests with tabs All / Complaint / Suggestion | Two pages: My Complaints, My Suggestions | One **My Requests** page with the three tabs |
| Student menu: View Responses | Responses only inside each request | New **View Responses** page |
| Student dashboard: 4 cards + Recent Requests | 4 cards + quick actions | 4 cards + **Recent Requests** table + quick actions |
| Request IDs C001 / S001 | Plain numbers | `C001`, `S001` codes |
| Staff: Manage Request page (priority, status, description, Add Response, Mark as Resolved) | Inline selects + reply pop-up | New **Manage Request** page |
| Admin menu: Manage Students, Manage College Staff | One Manage Users page | Two pages (students; staff and administrators) |
| Admin: View Reports with Requests Over Time and Staff Performance | Charts on the dashboard, no time chart | New **View Reports** page with the line chart and staff table |
| Admin dashboard: Students, Categories, Resolved, Open Requests + Recent Requests | 8 cards + charts | Same cards as the wireframe + Recent Requests |
| Folder structure: `pages/`, `services/` | One 37 KB `app.js` | `pages/`, `services/`, `components/`, `classes/` |

## New features

- **College student ID** (`USERS.StudentNumber`, e.g. S20230001): required at registration,
  unique, shown in My Profile, in Manage Students (add / edit / Student ID column) and to staff
  on the Manage Request page. New methods `User::isValidStudentNumber()`, `User::studentNumberTaken()`;
  the JavaScript `Student` class has a private `#studentNumber` field.
- **System Settings page** (administrator): college name, allow student registration on/off,
  most open requests per student. New `SETTINGS` table, `Setting` class, endpoints
  `administrator/settings.php` and `settings/public.php`, new method `Student::canSubmitMore()`.
- Upgrade script for existing databases: `database/migrations/003_student_number_and_settings.sql`.

## Project requirements

- **No external API or CDN.** React, ReactDOM, Babel and jQuery are local files in `frontend/vendor/`.
- **The four PDO steps in every database method:** connect (`Database::connect()`),
  prepare, bind (`bindValue` with the PDO type), execute. No `query()` shortcuts and no `execute([...])` arrays.
- **No SQL in endpoints.** New classes `Assignment` and `RequestType`; new methods
  `Staff::findAssigned()`, `Staff::updateStatus()`, `Staff::respond()`, `Response::findForRequest()`,
  `Response::findForStudent()`, `Analytics::requestsOverTime()`. Endpoints only check access,
  validate input and call one method.
- **PHP OOP:** new `abstract class Model` (parent of every database class); autoloading of classes.
- **JavaScript OOP:** new parent class `StudentRequest` (Complaint and Suggestion extend it);
  `getMenu()` overridden per role; `User.fromData()` factory; all `RequestManager` methods are
  inside the class; the token is a private field `#token`.
- **Code quality:** `app.js` split into one readable file per page; shared hooks and components in
  `components/common.js`; helper functions `readJsonBody()`, `jsonResponse()`, `jsonError()`.
- **jQuery for selected features:** `UiEffects` class (scroll to top on page change, fade in messages,
  hide success messages).

## Bug and security fixes

- `complaints/update.php` and `complaints/delete.php` now check the CRF (CSRF) token.
- Logout also checks the token.
- Students can no longer create new categories by typing a name; only listed categories are accepted.
- Staff can no longer set a request back to "Submitted" (that let the student edit or delete it again).
- A deactivated account is signed out on its next request (before: only at the next login).
- `ResolvedAt` keeps the first resolution time instead of being overwritten.
- Session cookie is HttpOnly and SameSite=Strict.
