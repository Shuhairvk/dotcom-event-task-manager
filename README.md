# EventFlow

A small internal task manager, built as my practical test for DotCom Event. I themed it
for an events and digital marketing agency: projects are events or campaigns, and tasks
are the work inside them (book the venue, design the invitation, plan the social posts).

Most pages are normal Laravel Blade pages. The **My tasks** page is built in React and
talks to a JSON endpoint in Laravel. More on that below.

## What you need

- PHP 8.2 or higher
- Composer
- MySQL (InnoDB tables)
- Node.js and npm (only to build the React part)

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

If you want to work on the React part, run `npm run dev` in a second terminal instead of
`npm run build`.

## Test login

- Email: `test@example.com`
- Password: `password`

The seeder creates 3 users, 5 projects, 30 tasks and 6 tags, and puts 1 to 3 random tags on
every task. All the seeded users have the password `password`. I made sure the test user
owns at least 2 projects so the list is not empty when you log in.

## What is in it

**Accounts**
- Register with name, email, password, password confirmation and an optional phone number
  (UAE format, 05XXXXXXXX). You are logged in right after registering.
- Login and logout. A wrong login shows an error and keeps the email in the field.
- Guests who open a project or task page are sent to the login page.
- The dashboard shows three numbers: my projects, tasks assigned to me, and my open tasks.

**Projects**
- List of my projects, 10 per page, with the total and done task count for each one.
- Create, edit and delete (with a confirm box). Name is required (max 150 characters) and
  the deadline can't be in the past.
- A project page shows its tasks, and you can filter them by status.

**Tasks** (inside a project, e.g. `/projects/1/tasks/5`)
- Form with an assignee dropdown and tag checkboxes.
- Tags are synced when you save, so a tag you untick is removed from the task.
- Validation is done in Form Request classes.

**My tasks** (React)
- All tasks assigned to me, across projects, with a search box, status and priority
  filters, pagination and a status dropdown on each row.

**Tags**
- Add, rename and delete tags. Any logged-in user can do it.

## Who can do what

I used two policies, `ProjectPolicy` and `TaskPolicy`, so the rules are in one place and
not scattered in the controllers.

- Project owner: can edit and delete the project, and add, edit and delete its tasks.
- Assigned user: can open the task and change its status. Nothing else. The status change
  has its own route and its own request class that only accepts `status`.
- Anyone else gets a 403 page.

## The React part

I did not want to rewrite the whole app in React, because the forms and CRUD pages work
fine and are simpler in Blade. I used React for My tasks because it is the page that
benefits most from being interactive.

- `resources/js/my-tasks.jsx` is the component. It uses `useState` and `useEffect` to load
  tasks from `/my-tasks/data` whenever the page or a filter changes.
- The search is debounced, so it waits a moment after you stop typing before calling the
  server.
- `TaskResource` decides what the JSON looks like.
- It uses the normal login session, and the status change sends the CSRF token in a header.

## Decisions I made

**Deleting a tag.** The tag is deleted and removed from every task it was on, but the tasks
stay. A tag is just a label, and I didn't think deleting a label should ever delete real
work. The tags page shows how many tasks use each tag, and the confirm box says it again
before you delete.

**"My open tasks".** I count tasks assigned to me that are not `done`.

**Project deadline.** It must be today or later. This means if you edit an old project
whose deadline already passed, you have to pick a new date or clear it.

**Deleting things.** Deleting a project deletes its tasks (database cascade). Deleting a
user keeps their tasks and sets `assigned_to` to null. Tasks use soft deletes.

**Mass assignment.** Models use `$fillable`. Things like the project owner and the
task's project are set through relationships, never from form input.

**N+1 queries.** The list pages use `with()` and `withCount()`.

## Notes from my setup

- My local MySQL was creating MyISAM tables, which broke the migrations (index too long,
  and no foreign keys). I set `'engine' => 'InnoDB'` in `config/database.php`, and also
  `Schema::defaultStringLength(191)` in `AppServiceProvider`.
- Windows blocked Rollup's native file on my machine, so `package.json` has an override
  that uses the WebAssembly build (`@rollup/wasm-node`). On a normal machine it makes no
  difference.

## What I would do next

- Write feature tests for the policies, since that is the part where a mistake matters most.
- Move more pages to React or Inertia if the team wants a single-page feel.
- Add email notifications when a task is assigned to someone.
- Add comments on tasks.