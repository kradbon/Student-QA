# Screen and action inventory

Run `php artisan route:list --except-vendor -v` for exact verbs, bindings and middleware. The URL families below group resource actions. Every authenticated role must be active. All web mutations use CSRF protection.

| Surface | Access and actions | Sources |
|---|---|---|
| /, /questions, /questions/{id}, /tags, /users, /leaderboard | Guest and all roles read public questions, closed threads, published answers, active accounts and categories. Author and staff can view nonpublic questions by ID. Signed-in home redirects by role. | Questions, answers, users, categories, votes |
| /login, /register, /language, /logout | Guest login and registration when enabled. All may set locale. Authenticated logout. | Users, platform settings, session |
| /dashboard, /profile, /settings, /notifications | Own profile, password, avatar, locale, read one or all notifications. Settings redirects to profile. | Users, notification morph |
| /student/dashboard, /student/questions, /student/answers | Student only, personal posts, balances and activity | User relationships |
| /ask, /questions/create, /student/questions/create, /questions/similar | Student composer aliases, authenticated similarity lookup | Active categories, public posts |
| /questions, /questions/{id}/edit, /questions/{id}/close, /answers | Students create questions and answer other published questions. Owner or admin edit and delete. Owner or admin close published question. Author accepts on own published question. | Policies, private files, reputation |
| Votes, /reports, /attachments, /answer-attachments | Students vote and report others' published posts. Authenticated downloads require parent visibility. Hidden answer files restricted to staff. | Votes, reports, attachments |
| /moderator, /review, /moderator/queue, content, questions, answers, reports, history, users | Moderator and admin review pending work, hide and restore content, resolve reports, see history and manage account status. Moderator targets students only. No self-sanctions. | Reports, logs, posts, users |
| /admin, users, content, categories, settings, reports/{type} | Admin metrics, roles and account status, content, category CRUD, registration, locale and upload settings, streamed users/questions/answers/activity CSV. No self-demotion. | All operational tables except private study records |
| /up | Framework liveness | Application boot |

| Added URL family | Permissions and restrictions |
|---|---|
| GET /atlas and /paths | Everyone sees public subject connections and available paths only. |
| PUT or DELETE /topics/{category}/follow | Active student, own subscription only. |
| POST /paths, PATCH /paths/{path} | Moderator or administrator publishes a sequence or archives it. |
| PUT /paths/{path}/progress | Student only, own progress, one step at a time. |
| GET /study, /study/review, /study/export | Student only, own currently available sources. JSON export is streamed and rate limited. No staff override. |
| PUT /study/questions/{question}, PATCH or DELETE /study/{item}, POST /study/{item}/grade | Student only. Server derives owner, checks answer parent and publication. Updates and grading require availability. Delete uses owner relationship. Early repeated grading returns 409. |
| POST /questions/preview | Signed-in HTML preview with bounded, restricted CommonMark. |
| DELETE /answers/{answer}/accept | Student who owns the open question and selected that published answer. |
| PUT /notifications/preferences | Current account only. Can mute votes, answers and acceptance. Staff and account messages stay enabled. |
| GET /questions/{question}/revisions and /answers/{answer}/revisions | Post author, moderator or admin. Answer history also requires parent visibility. Owning the question does not grant access to another author's answer history. |
| GET /ready | Public, no session. Returns readiness and a short release identifier when available. |
| GET /users/{member} | Active accounts with a public profile. Each displayed card also requires explicit sharing and an available source. |
| POST /student/onboarding, PATCH /study/folder, DELETE /study/notes/{note} | Students manage their own follows, folders and retained notes. |
| POST /moderator/cases/{type}/{id}, /moderator/bulk | Staff claim, release or escalate pending cases. Escalated cases require admin review. Bulk approval or rejection requires confirmation and a note. A stale selection rolls back the entire batch. |
| POST /profile/account | Current password required for export, session revocation, email challenge changes or closure. Only students can close an account and confirmation is required. |
| /forgot-password, /reset-password, /challenge, /email/verify | Account mail must be configured. Recovery requires an active verified identity. Verification links are signed and tied to the signed-in user. |

Question and answer update forms require the current revision. Pending reviews, report decisions and direct hide/restore actions reject stale or absent tokens with HTTP 409. A report whose source was deleted can only be dismissed using a refreshed queue entry.
