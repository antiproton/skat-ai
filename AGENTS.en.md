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

## Ongoing bilingual documentation

Maintain all project guides, README files, project rules and documents in `docs/` in **both German and English**. Keep the German edition at its existing path, such as `README.md`. Place the complete English edition alongside it as `README.en.md` or `NAME.en.md`. Link each edition to its counterpart at the top. Keep internal navigation in the chosen language.

- Commit new documents, corrections and additions in both languages together. Before committing, compare links, versions, dates, commands, paths, test results and figures.
- Review both main READMEs and maintain the relevant development history, changelog, research log, benchmarks, architecture, roadmap and environment documents at each milestone. Document changes to features, versions, requirements, installation, configuration, databases or tests in the same commit.
- Describe first installation and updates separately for XAMPP and IONOS. When uploads change, update the FileZilla list, server files to preserve and any migration steps.
- Record new test results in the development history with the date, version, environment and source. Distinguish user reports from tests run directly. Close earlier open items explicitly, list outstanding checks, retain unsuccessful approaches and identify gaps in the historical record.
- Never publish credentials. Publish local raw benchmark data only with explicit permission.
