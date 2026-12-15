# Delivery sequence

1. P0 guard data, credentials, visibility, authorization and state changes. Capture baseline and regression fixtures.
2. P1 establish shell, discovery and reading components, auth controls, composer and theme behavior. Check keyboard, typography, multilingual layouts and small screens.
3. P2 prioritize search, saving, trust, notifications and operational safety. Preserve old URLs and balances.
4. P3 connect saved information with private notes and spaced recall. Follow with topic relationships, contributor routing, paths and editorial work.
5. P4 keep AI, messaging, offline caches, realtime and outbound delivery disabled until a provider, consent, limits, failure tests and operating procedures exist.
6. P5 run security, access, query, browser, localization, migration and deployment checks on each slice.

## Traceability

Paths in the Files column refer to controllers, services, resources and tests in the Laravel tree. Migration numbers are the hour prefix of the five 2026_12_15 files.

| Scope | Files | Migration | Access | Evidence | State |
|---|---|---|---|---|---|
| P0 startup, nested visibility, review conflicts, last-admin races | railway.toml, DatabaseSeeder, AttachmentController, ModerationController, Admin/UserController, ProtectResponses | none | policies and locked actor/target | BoundaryTest, PathTest, PlatformWorkflowTest, tests/MySQL | SQLite and selected MySQL races verified |
| P0 edit comparisons, closed restoration, attachment cleanup | RevisionController, PostRevisions, PostAttachments, ModerationController, routes/console.php | 05 | author or staff history, locked writes, operator cleanup | PostIntegrityTest, screens/revisions | implemented |
| P1 navigation, keyboard, responsive reading, themes | layouts, components, study.css, app.js | none | rendered role links | screens/home-light, mobile, thread, solved-dark | implemented |
| P1 public, discovery and editor | LandingController, QuestionController, SaveQuestionRequest, PostMarkup, editor.js | 02, 03 | student post, owner/admin edit, signed preview | BoundaryTest, screens/composer, feed-tj | implemented |
| P2 multilingual lookup, public totals | QuestionSearch, AdminController, LandingController | 03 | visibility scopes, admin role | BoundaryTest, AtlasTest, QueryBudgetTest | SQLite verified |
| P2 reputation history, voting, accept and undo | ReputationService, VotingService, AnswerController | 01 | policies and locks | BoundaryTest, PlatformWorkflowTest | prospective journal implemented |
| P2 notification choices, language and deep links | PlatformNotification, NotificationController | 04 | own inbox | PathTest, BoundaryTest, screens/notifications | implemented |
| P3 topic links, gaps, follows, opt-in routing | AtlasController, StudentDashboardController, Question, community/atlas | 03 | public graph, private follows | AtlasTest, screens/atlas | implemented with bounded sample |
| P3 bookmarks, notes, JSON export and recall | StudyController, StudyItem, views/study, save-post | 01 | owner via student middleware | StudyTest, screens/library, review | implemented |
| P3 curated question paths | PathController, LearningPath, community/paths | 04 | staff publish/archive, self progress | PathTest, screens/paths | implemented with sequential steps |
| P4 integrations | no provider, consent or shared cache enabled | none | disabled | no external calls | deferred |
| P5 verification | tests/Feature, tests/Browser, tests/MySQL, docs/apex | all | disposable SQLite and MySQL 8.4.3 | quality-report.md | local checks passed, hosting pending |

## Workstream status in priority order

1. Release safety. Isolated migration, five contention scenarios, SQL restore, proxy and cookie tests, and read-only preflight implemented. Host ingress, actual accounts, tracked snapshot replacement and persistent database plus upload recovery remain deployment gates.
2. Post integrity. Implemented permissioned revision comparisons, closed-state restoration, rollback-safe file cleanup and required fresh revisions for edits and staff decisions. History and closure tracking are prospective.
3. Staff operations. Build assigned cases, escalation, reasoned decisions, contextual history and confirmed bulk review with conflict tests.
4. Account lifecycle. Add verified mail-based recovery, managed sessions, reauthentication, user data portability, deletion policy and optional audited MFA.
5. Discovery scale. Bound answer loading, avoid materializing every vote, benchmark full-text and short Unicode queries on MySQL, optimize suggestions and clarify sort and date labels.
6. Admin analytics. Add date-filtered reporting, safe audit metadata, first-response medians, throughput, category coverage and filtered CSV.
7. Community trust. Add public privacy-controlled profiles, achievements, period rankings and human-reviewed abuse signals.
8. Participation. Add opt-in mentions, grouped notification delivery, topic alerts with frequency caps and a private onboarding flow.
9. Learning depth. Extend study hints, editorial prerequisite links, path versioning, folder lifecycle, explicit consent for sharing and safe retention after source deletion.
10. Accessibility and localization. Complete live gallery, legacy UI cleanup, all-locale plurals, zoom, screen-reader and long-content review.
11. Reliability. Add a readiness probe, correlated operational logs, slow CPU/network runs, field measurement plan and tested queue runbook.
12. Optional services. Reassess AI, offline, realtime and external integrations only after privacy, provider and reliability gates. No third-party credentials or consent assumed.
