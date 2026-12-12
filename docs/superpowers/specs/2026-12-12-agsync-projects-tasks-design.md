# Stage 4 — Projects and tasks (design and plan)

The owner asked to start straight away; these are the builder's calls.

## Decisions

- **Visibility is per record.** `projects.view` shows only projects a person manages or belongs to;
  `projects.view_all` shows all. Every project, task, file and time route goes through a policy.
- **Task work.** `tasks.manage` creates and edits tasks. Assignees may move their own task, comment and
  log time without it.
- **Default roles receive permissions added by later releases** once; a permission an administrator
  removed is not given back.
- **Statuses** are fixed enums. Project status changes go through one service method and are kept in a
  history table.
- **Money** is DECIMAL with bcmath. Internal cost needs `projects.financials`, is never serialised or
  audited by value. Received and remaining amounts arrive with payments (Stage 5).
- **Progress** is the weighted average of milestones (a milestone with tasks takes their average),
  otherwise the average of top-level tasks. A manual override needs `projects.manage_progress`.
- **Overdue** means due before today in `app.business_timezone` (Africa/Cairo) and not completed or
  cancelled. Timestamps stay in UTC.
- **Kanban** uses native drag and drop, with a status menu on each card for touch and keyboard.
- **Publishing to the portfolio** makes an unpublished draft from safe fields only: name, client notes,
  category, technologies, live URL, completion date.
- **Assignment notifications** are queued now (not to the person assigning). Deadline reminders wait for
  the scheduler (Stage 8).
- **Deferred tabs:** contracts, client feedback, change requests, hosting.

## Tasks (test first, commit each)

1. Schema, models, permissions, seeder.
2. Projects, members, status history, milestones, updates, progress.
3. Tasks, subtasks, dependencies, comments, time, board endpoint.
4. Screens.
5. Profiles, dashboard counts, portfolio publishing, notifications.
