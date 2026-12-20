# EventFlow

A small internal task manager, built as my practical test for DotCom Event. I themed it
for an events and digital marketing agency: projects are events or campaigns, and tasks
are the work inside them (book the venue, design the invitation, plan the social posts).

Users register, create projects, add tasks to them, assign a task to any registered user
and put tags on it. The owner of a project controls everything inside it. The person a
task is assigned to can open it and change its status, nothing else.

Built with Laravel 12, PHP 8.2+, MySQL, Blade for the pages, React for the My tasks page,
and a separate REST API (`/api/v1`) secured with Laravel Sanctum.

## What you need

- PHP 8.2 or higher
- Composer
- MySQL (InnoDB tables)
- Node.js and npm (to build the CSS and the React part)

## How to run it

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Create an empty MySQL database, put its name and login in the `DB_*` lines of `.env`, then:

```bash
php artisan migrate:fresh --seed
npm install
npm run build
php artisan serve
```

Open http://127.0.0.1:8000

While working on the CSS or React, run `npm run dev` in a second terminal instead of
`npm run build`.

## Test login

- Email: `test@example.com`
- Password: `password`

The seeder creates 3 users, 5 projects, 30 tasks and 6 tags, and puts 1 to 3 random tags on
every task. All seeded users have the password `password`. The test user always owns at
least 2 projects, so the list is not empty after logging in.

## Running the tests

```bash
php artisan test
```

The tests run on an in-memory SQLite database, so they never touch your MySQL data (the
base test case refuses to run on anything else). They need the `pdo_sqlite` PHP extension.

What is covered:
- Registration and login: validation rules (including the UAE phone format), hashed
  passwords, old input kept on errors, login rate limit, guests redirected to login
- Dashboard counters
- Projects: list with task counts, 10 per page, create, update, delete, validation,
  status filter, and 403 for everybody who is not the owner
- Tasks: nested routes, assignee and tags, tags detached when removed, soft delete,
  the assignee changing only the status, 404 when a task is opened through the wrong project
- Tags: CRUD, unique names, what happens when a tag in use is deleted
- Policies written as a role by ability matrix
- Database rules: cascade delete, null on user delete, unique tag pair, soft deletes, seeder
- The whole API: tokens, 401, 403, 404 and 422 responses, filters, pagination, status endpoint

## What is in it

**Accounts**
- Register with name, email, password, password confirmation and an optional phone number
  (UAE format 05XXXXXXXX). You are logged in right after registering.
- Login and logout. A wrong login shows an error and keeps the email in the field.
- Guests who open a project or task page are sent to the login page.
- The dashboard shows my projects, tasks assigned to me, and my open tasks.

**Projects**
- List of my projects, 10 per page, with the total and done task count for each.
- Create, edit and delete (with a confirm box). Name is required (max 150 characters) and
  the deadline can't be in the past.
- A project page shows its tasks, filterable by status.

**Tasks** (inside a project, e.g. `/projects/1/tasks/5`)
- Form with an assignee dropdown and tag checkboxes.
- Tags are synced on save, so a tag you untick is removed from the task.
- Validation is done in Form Request classes.

**My tasks** (React)
- All tasks assigned to me across projects, with a search box, status and priority
  filters, pagination and a status dropdown on each row.

**Tags**
- Add, rename and delete tags. Any logged-in user can do it.

**Layout**
- All CSS is in one stylesheet (`resources/css/app.css`) built with Vite, with no inline
  styles or inline scripts in the views.
- It works on phones: a menu button under 768px, and tables turn into cards under 720px.

## Who can do what

Two policies, `ProjectPolicy` and `TaskPolicy`, hold the rules, so they are not scattered
around the controllers.

- Project owner: edit and delete the project, add, edit and delete its tasks.
- Assigned user: open the task and change its status. Nothing else. The status change has
  its own route and its own request class that only accepts `status`.
- Anyone else gets a 403.

## The API

The API lives under `/api/v1`, separate from the Blade pages. It uses Laravel Sanctum
tokens, returns JSON through API Resources, and uses the same Form Requests and Policies
as the web pages, so validation and permissions exist in one place only.

Errors are always JSON: 401 without a token, 403 when you are not allowed, 404 when it
does not exist, 422 with an `errors` object when validation fails. Login and register are
rate limited, and the other endpoints allow 60 requests per minute.

| Method and URL | What it does |
|---|---|
| POST `/api/v1/register`, `/api/v1/login` | Create an account or log in, returns a token |
| POST `/api/v1/logout` | Revoke the current token |
| GET `/api/v1/me` | The logged-in user |
| GET `/api/v1/dashboard` | The three counters |
| GET, POST `/api/v1/projects` | List (10 per page, `per_page` up to 50) and create |
| GET, PUT, DELETE `/api/v1/projects/{id}` | Show with its tasks, update, delete (owner only) |
| GET, POST `/api/v1/projects/{id}/tasks` | List (filters: `status`, `priority`, `search`) and create |
| GET, PUT, DELETE `/api/v1/projects/{id}/tasks/{task}` | Show, update, delete |
| PATCH `/api/v1/projects/{id}/tasks/{task}/status` | Change only the status (owner or assignee) |
| GET `/api/v1/my-tasks` | My assigned tasks, with the same filters and pagination |
| GET, POST `/api/v1/tags` and GET, PUT, DELETE `/api/v1/tags/{id}` | Tags |
| GET `/api/v1/users` | Names only, for the assignee dropdown |

Try it in PowerShell:

```powershell
$body = @{ email='test@example.com'; password='password' } | ConvertTo-Json
$r = Invoke-RestMethod -Method Post -Uri http://127.0.0.1:8000/api/v1/login -Body $body -ContentType 'application/json' -Headers @{Accept='application/json'}
$h = @{ Accept='application/json'; Authorization="Bearer $($r.token)" }
Invoke-RestMethod -Uri http://127.0.0.1:8000/api/v1/projects -Headers $h | ConvertTo-Json -Depth 6
```

A `PUT` on a task replaces its tags, so send the full list of tag ids you want it to keep.

## The React part

I did not want to rewrite the whole app in React, because the forms and CRUD pages work
fine in Blade. I used React for My tasks, because that page benefits most from being
interactive, and it reads its data from the API above.

- `resources/js/my-tasks.jsx` uses `useState` and `useEffect` to load tasks from
  `/api/v1/my-tasks` whenever the page or a filter changes.
- The search is debounced, and the previous request is aborted when a new one starts.
- `TaskResource` decides what the JSON looks like.
- The page is on the same site, so it uses the login session (Sanctum stateful mode) and
  sends the CSRF token in a header when it changes a status. Outside clients use tokens.

## Decisions I made

**Deleting a tag.** The tag is deleted and removed from every task it was on, but the tasks
stay. A tag is just a label, and I didn't think deleting a label should ever delete real
work. The tags page shows how many tasks use each tag, and the confirm box says it again.

**"My open tasks".** I count tasks assigned to me that are not `done`.

**Project deadline.** It must be today or later. If you edit an old project whose deadline
already passed, you have to pick a new date or clear it.

**Deleting things.** Deleting a project deletes its tasks (database cascade). Deleting a
user keeps their tasks and sets `assigned_to` to null. Tasks use soft deletes.

**Mass assignment.** Models use `$fillable`. The project owner and the task's project are
set through relationships, never from the request.

**Privacy in the API.** Task and project responses only include the id and name of other
users. Emails and phone numbers are never sent for assignees or owners.

**N+1 queries.** The list pages use `with()` and `withCount()`.

## Notes from my setup

- My local MySQL was creating MyISAM tables, which broke the migrations (index too long,
  and no foreign keys). I set `'engine' => 'InnoDB'` in `config/database.php`, and also
  `Schema::defaultStringLength(191)` in `AppServiceProvider`.
- Windows blocked Rollup's native file on my machine, so `package.json` has an override
  that uses the WebAssembly build (`@rollup/wasm-node`). On a normal machine it makes no
  difference.
- `SANCTUM_STATEFUL_DOMAINS` in `.env` must contain the address you open the site on
  (`127.0.0.1:8000` or `localhost:8000`), otherwise the React page gets a 401.

