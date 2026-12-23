# Repository audit

The executable application is the Laravel monolith under app, routes/web.php and resources. The standalone coursework examples under docs, SQL reference files and public/assets/js/app.js are separate from the Vite entry points. Existing docs/09-design and 11-frontend describe earlier iterations. The README's PHP floor is stale. composer.json requires ^8.4.1. Initial lock versions were Laravel 13.40.0, PHPUnit 12.5.43, CommonMark 2.10.7, Vite 8.3.7 and Tailwind 4.3.5. Local PHP 8.5.12 includes SQLite, pdo_mysql, mbstring and GD. Node 24.16.0. No isolated MySQL server identified.

The second pass located MySQL 8.4.3 in Laragon, outside PATH. See the isolated rehearsal in [architecture.md](architecture.md) and the results in [quality-report.md](quality-report.md).

## Findings

- The old startup script forced SQLite and ran a credential-resetting demo seeder at every boot. Startup no longer seeds. Audit existing demo identities and replace the tracked database with provisioned persistent storage before deployment. No snapshot opened or rewritten here.
- Answer attachment and reporting checks lacked one level of visibility. Hidden answers and hidden parents need independent enforcement. The generic question route intercepted /questions/create. Stored notification links needed a local destination allowlist.
- Acceptance retries sent duplicate notifications. Account role and review checks could race. The existing reputation table is a mutable balance per event, with a unique key, +10 / −2 votes and +15 acceptance. The question owns the single accepted answer pointer. SQL does not guarantee it belongs to the same parent.
- The guest landing mixed fixture headings with real records. The feed repeated the first records and called all topics followed. There is a category FK and no independent tag system. The browser loaded the Vite entry rather than the standalone lab script.
- Login regenerates sessions, logout invalidates them and active status is checked by web middleware. Review production proxy trust, session flags, private upload retention, dependency advisories, and legacy inline handlers before deployment.

## Interaction research

Public documentation reviewed during this session, without signing into external services.

- [Linear](https://linear.app/docs/creating-issues) scopes command actions to selection. [GitHub](https://docs.github.com/en/get-started/accessibility/github-command-palette) combines keyboard navigation and search. Use the same destinations as visible role navigation.
- [Notion](https://www.notion.com/help/search) distinguishes workspace and database filters. Give question search an explicit scope and keep filters in its URL.
- [Stack Overflow](https://stackoverflow.com/help/accepted-answer) distinguishes the author's selection from community voting. Keep the signals separate.
- [Reddit](https://support.reddithelp.com/hc/en-us/articles/17098769739156-Official-Reddit-App-FAQ-for-iOS) has a Saved destination for posts and comments. [Duolingo](https://blog.duolingo.com/guide-to-duolingo-practice-hub/) offers specific review activities. Connect saved sources directly to practice.
- [Figma forum](https://forum.figma.com/ask-the-community-7/persistent-variables-library-update-21599) describes finding actions via menu search. This is weaker secondary evidence. Its help page was unavailable. No claims about live interface layouts or relative product quality.
