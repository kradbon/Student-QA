# Delivery sequence

1. P0 guard data, credentials, visibility, authorization and state changes. Capture baseline and regression fixtures.
2. P1 establish shell, discovery and reading components, auth controls, composer and theme behavior. Check keyboard, typography, multilingual layouts and small screens.
3. P2 prioritize search, saving, trust, notifications and operational safety. Preserve old URLs and balances.
4. P3 connect saved information with private notes and spaced recall. Follow with topic relationships, contributor routing, paths and editorial work.
5. P4 keep AI, messaging, offline caches, realtime and outbound delivery disabled until a provider, consent, limits, failure tests and operating procedures exist.
6. P5 run security, access, query, browser, localization, migration and deployment checks on each slice.

## Traceability

Paths in the Files column refer to controllers, services, resources and tests in the Laravel tree. Migration numbers use the hour prefix of the 2026_12_15 files unless dated explicitly.

| Scope | Files | Migration | Access | Evidence | State |
|---|---|---|---|---|---|
| P0 startup, nested visibility, review conflicts, last-admin races | Dockerfile.vercel, DatabaseSeeder, AttachmentController, ModerationController, Admin/UserController, ProtectResponses | none | policies and locked actor/target | BoundaryTest, PathTest, PlatformWorkflowTest, tests/MySQL | SQLite and selected MySQL races verified |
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
| P5 Vercel deployment | Dockerfile.vercel, scripts/vercel-start.sh, PostAttachments, AvatarController | 2026_12_23 | private attachments, public avatars | DatabaseUploadsTest, tests/MySQL | live verification pending |
| P5 verification | tests/Feature, tests/Browser, tests/MySQL, docs/apex | all | disposable SQLite and MySQL 8.4.3 | quality-report.md | local checks passed, hosting pending |

## Workstream status in priority order

1. Release safety. Six contention tests, SQL restore, proxy and cookie tests, initialization, asset readiness and preflight implemented. Check host persistence, access and upload recovery separately.
2. Post integrity. Revision comparisons, closed-state restoration, rollback-safe file cleanup and fresh review tokens implemented.
3. Staff operations. Assignment, escalation, rationale, history and confirmed atomic bulk review covered by CaseReviewTest.
4. Account lifecycle. Verified recovery, optional email codes, session revocation, export and student closure covered by AccountLifecycleTest. Live delivery stays off by default.
5. Discovery. Twenty answers per page and ranked answer links tested in DiscoveryTest. MySQL search scans remain a scaling concern.
6. Admin analytics. Date filters, CSV, first-response median, throughput and category coverage implemented.
7. Community. Opt-in profiles, period rankings and staff review of repeated reports implemented.
8. Participation. Onboarding, mentions and topic alerts implemented with separate frequency limits. Grouped delivery remains open.
9. Learning. Hints, prerequisite links, path versions, folder changes, consent and retained notes covered by DiscoveryTest and StudyPrivacyTest.
10. Accessibility and localization. See the browser captures. Screen-reader, zoom, plural forms and long-content review remain open.
11. Reliability. Readiness probe and request IDs implemented. Slow network, field measurements and asynchronous worker procedures remain open.
12. Optional services. AI, offline, realtime and external integrations remain deferred.
