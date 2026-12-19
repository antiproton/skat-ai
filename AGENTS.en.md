# Web Skat AI – Development workflow

[Deutsch](AGENTS.md) · **English**

## Project and workflow

- The repository is `antiproton/skat-ai`. The project branch is `main`.
- Develop and test changes before committing directly to GitHub when authorised.
- The user synchronises through GitHub Desktop with **Fetch origin** and **Pull origin**. Write synchronisation instructions for GitHub Desktop.
- The local environment uses Windows and XAMPP at `C:\xampp\htdocs\skat-ai`, PHP 8.0.28 or later and MySQL. The current reference installation uses PHP 8.3 and MariaDB.
- Target IONOS hosting without requiring Composer.
- Use JavaScript, PHP and SQL. Project code is MIT licensed. Keep the interface available in German and English.
- Separate rules, interface, bots and training. Report actual tests and limitations.

## Source code conventions

Use UTF-8 without a BOM, four spaces, readable multiline formatting and German comments in project-owned PHP, JavaScript, CSS and SQL files. Include project, creation date, last edit, version, authors (ChatGPT / Dr. R. Urban) and licence (MIT) in the file header. Preserve creation dates. Update edit dates and file versions when making changes. Leave third-party assets and original licence texts unchanged.

## Documentation

- Keep all guides, READMEs, project rules and `docs/` as short as possible. Link to details. Avoid repetition.
- Commit German (`NAME.md`) and English (`NAME.en.md`) together. Link both versions at the top. Keep navigation in the chosen language. Check links, dates, figures, versions, paths and commands.
- At each milestone, update both READMEs and affected documents alongside the changes. Separate installation and updates for XAMPP and IONOS. Maintain FileZilla lists, files to preserve and migration steps.
- Group results by date, version and environment in the development history. Separate user reports from direct tests. Note failures, gaps and open or resolved checks. Skip repeated screenshots.
- Never publish credentials. Publish raw local benchmarks only with explicit permission.
