# Architectural decisions

## 2026-12-29: Tier 0

- **Accounts by invitation only.** Fortify's registration feature is off. An invitation fixes the email and role, lasts 7 days and works once. Only the token's SHA-256 hash is stored.
- **One role per user, stored as an enum.** Policies decide access. The role is not mass assignable.
- **Users cannot change their own email.** It is the login and the invited address.
- **`documents.status` holds the editorial workflow only.** `generating` and `published` are derived from generation runs and publications, so a published document can have a draft under revision.
- **`document_sections.revision` supports optimistic locking.** Autosave and AI results must compare it before writing.
- **Perspectives in use cannot be deleted,** only disabled. The database enforces it.
- **Dates are stored in Mexico City time.** Mexico City has had no daylight saving time since 2022, so stored times are unambiguous.
- **Sass stays on 1.x.** Bootstrap 5.3.9 does not compile on Sass 2.
- **Tests run on MariaDB, not SQLite,** because later tiers depend on row locks and full-text search.
- **The database queue is used first.** `retry_after` (360 s) must stay above the worker's `--timeout` (300 s), or a slow job would run twice.

## 2026-12-29: new style and Hostinger shared hosting

- **The client's "Reflexiones" mockup is the visual reference.** The main reader is 80 years old: text is 16 px or larger, controls are about 50 px tall, icons always carry a label, and people are addressed as "usted".
- **All sizes are in rem,** so browser zoom and larger default text keep working.
- **Fonts are the system's own** (system-ui and Georgia). Nothing is downloaded.
- **Production is Hostinger shared hosting,** which runs MariaDB. A cron job starts a queue worker every minute and each worker stops after 55 seconds, so there is almost always one listening. This replaces Supervisor.
- **No feature may need `proc_open`, `exec`, `symlink` or `pcntl` in production.** Without `pcntl` the worker cannot stop a stuck job, so every HTTP call sets its own timeout.
- **Chromium does not run there,** so PDFs are made with PHP (see Tier 3).

## 2026-12-29: Tier 1, the editor

- **One Tiptap editor per section, drawn as one sheet.** The toolbar acts on the section used last. Text cannot be selected across sections.
- **The server cleans editor content with its own allowlist** (`ContentSanitizer`) and builds the HTML itself (`HtmlRenderer`). Stored HTML is never trusted or echoed. This replaces the tiptap-php and html-sanitizer packages: tiptap-php lacks font size, line height and indentation. The limits in `resources/js/editor/extensions.js` must match the PHP class.
- **Editor content travels as a JSON string,** because Laravel's input middleware would trim spaces inside the text.
- **A save with an old revision is refused (409)** and the person chooses which text to keep. Repeating an identical save is not a conflict.
- **Automatic copies:** at most one per section every 10 minutes while writing, and the last 50 are kept. Document versions are made by hand and before every restore, so a restore can be undone.
- **The central phrase section shows the document's phrases.** They are edited under "Título y frases", never in two places.
- **Archived documents are read-only.**
- **Images are private files** served after an access check. JPG, PNG, WEBP and GIF only, up to 8 MB. Removing an image from the text does not delete its file, because older versions may use it.

## 2026-12-29: Tier 2, AI and credits

- **Own OpenAI client (`OpenAIService`) instead of the Laravel AI SDK,** which the roadmap had recommended. SDK 1.7.0 has no background mode for OpenAI and does not flag refusals. The client is a thin layer over Laravel's `Http`, so changing it later affects one class.
- **OpenAI writes in background mode.** The application sends the request, keeps the response id and asks for the result later, so no PHP process waits for a long answer. Both the open editor and the queue worker move the work forward. A one-minute claim on `next_check_at` keeps them from doing the same step twice.
- **Credits are a ledger.** Creating a generation reserves its credits. It is then charged or refunded once, under a shared idempotency key. `users.credit_balance` and `credit_reserved` are cached totals of that ledger.
- **The AI never overwrites text.** It fills in empty sections. Anywhere else it leaves a suggestion to accept or discard, and accepting one keeps a copy of the earlier text. A suggestion for a selection is refused if that text has changed.
- **The AI answers in a small block format** checked against a JSON Schema and again on the server. `ContentConverter` turns it into editor content, so the AI controls no styles, links or HTML.
- **Sources are marked, not trusted.** Quotations, references and precise citations get a highlighted "[Requiere verificación]" until a person checks them. The marks are found by rules, so an unusual citation can escape them.
- **People's texts travel as data,** in a JSON message separate from the instructions.
- **Prices in `config/ai.php` were read from OpenAI's pricing page** in December 2026. Usage stores tokens and the cost at that moment. A model without a price shows no cost.
- **Prompts live in code** with `PromptBuilder::VERSION`. Each perspective's instructions live in the database with their own version. Every generation records both.

Not included: generating only a document's structure, links and footnotes in AI texts, buying credits, and a conversation with memory. The assistant answers single questions.

## 2026-12-29: Tier 3, publishing and PDF

- **PDFs are made with Dompdf,** the client's choice over an outside service or a VPS. It needs no other program, runs inside the request and has a permissive enough licence (LGPL). mPDF was left out because it is GPL. Dompdf has no flexbox or grid, so print has its own layout, `exports/document.blade.php`.
- **The preview is the PDF itself,** so it cannot differ from the download.
- **Page numbers in the table of contents are written after layout,** at the place where Dompdf put each entry.
- **PDF fonts are free ones that stand in for the editor's:** Gelasio for Georgia, Liberation for Arial and Times New Roman, DejaVu for Verdana. DejaVu also prints letters that the others lack, such as Greek.
- **Everything readers see comes from one array,** `VersionService::snapshotData()`. The reading view, the PDF, the review and the article are drawn from it.
- **An article is a pointer to a stored version.** Editing the draft cannot change it. One `document_publications` row per document keeps the address stable, and earlier published texts stay under Versiones.
- **A document in review is read-only,** and approval publishes exactly the version that was sent. Administrators publish directly. Reviewers cannot approve their own text.
- **Withdrawing an article is a visibility ("Nadie más"),** not a deletion. Archiving a document does not withdraw its article.
- **Sections without text are left out** of the article and the PDF.
- **Search uses LIKE on every word,** which ignores accents and finds parts of words. Move to a full-text index if the library reaches thousands of studies.
- **Templates are rows in `document_templates`,** inserted by the migration. There is no screen to edit them yet.
- **The PDF of an article is made once per version** and kept in `storage/app/private/publications`. A visual template edited later does not change it.

## 2026-12-29: Tier 4, administration and launch

- **Settings** live in one table and are laid over `config()` when the application starts. Only the keys in `SettingsService::KEYS` can be changed that way. Secrets stay in `.env`.
- **Accounts are disabled, never deleted**, so documents, articles and the credit ledger keep their author. The middleware ends open sessions. Nobody can change their own role or access, which guarantees that one administrator remains.
- **Backups are written in PHP** because shared hosting may block `mysqldump`. A copy is one ZIP with SQL, one statement per line, and the images. Published PDFs are left out because they are made again on demand. Restoring checks that the file is ours and complete before it erases anything. `BackupTest` restores for real.
- **Errors are grouped** by class and place, and each one is emailed at most once a day. No outside monitoring service receives data. Query values are left out, because they can be somebody's text.
- **Style changes reach published PDFs.** The words of an article stay fixed, but its look follows the style. The PDF's file name carries a hash of the style.
- **Content Security Policy** allows scripts only from the application's own files. Inline styles are allowed because the editor's formats are style attributes.
- **`AccessTest`** lists every route that visitors can open and tries every administration route as author and reviewer. A new public route fails the test until it is added there on purpose.

## 2026-12-30: costs instead of credits, and the reading page

- **Credits are gone** because the site is for personal use. This replaces the credit ledger of Tier 2. The old tables and columns stay in the database, unused, so no record is lost. Nothing limits monthly spending, by the client's choice; the limits per minute and per day remain.
- **Every generation stores its tokens and cost:** input, cached, cache writes, output, reasoning. OpenAI bills cache writes at 1.25 times the input price, which `OpenAIService::cost()` counts.
- **A saving not used yet:** `prompt_cache_options.mode=explicit` should avoid cache writes. It could not be tried without access to OpenAI.
- **Estimates** come from `CostEstimator`. The prompt size is measured. The length of the answer is a guess until three real operations of the same kind and depth, with the same model and effort, replace it with their average.
- **`--bar-height`** holds the real height of the fixed bar, kept by `app.js`. Anything sticky below the bar uses it.
- **Only the formatting tools stick in the editor.** The row with the panels and page size scrolls away, to leave room on laptops.
- **The public article has its own view,** `library/show.blade.php`. The reading view and the review keep `documents/article.blade.php`.
- **The index is beside the text on wide screens and in a drawer on small ones.** The breakpoints are in em, so a larger browser text size also gets the drawer.
- **Visitors see no sign-in link.** The address is `/iniciar-sesion`.

## 2026-12-30: phones, tablets and pesos

- **Costs are stored in dollars and shown in pesos** with `ai.pesos_per_dollar`, which an administrator edits. No outside service is asked for the rate.
- **The menu becomes a drawer below 75em, or 87.5em on touch screens,** so large tablets lying down get it and laptops of the same width do not. The breakpoints are `$phone` and `$compact-menu` in `_tokens.scss`.
- **On phones the editor's tools are fixed at the bottom.** The on-screen keyboard covers the page without resizing it, so `phone-bar.js` places them with `visualViewport`.

## 2026-12-31: studies from ChatGPT or Claude

- **The person carries the texts by hand.** The application writes the instructions, they go into the chat app the client already pays for, and the answer is pasted back. Nothing calls an outside service, so there is no key and no cost here.
- **The format is the one the assistant already uses** (`ResponseSchema::blocks()`), inside an object with the title, phrases and sections. `ContentConverter` turns it into editor content, so sources get the same "[Requiere verificación]" mark.
- **Three texts, one class (`ChatPrompt`):** a new study, sections for an open document (it sends what is already written) and a message to go on after a cut. The writing rules come from `PromptBuilder`, so both ways of using AI follow the same ones.
- **`JsonReader` replaces `json_decode()`** because chat answers arrive with unescaped quotes, trailing commas or no end. It keeps what arrived and tells which object was cut.
- **After a cut the chat sends the missing sections whole,** not the rest of a sentence. An answer that does go on from the same word is joined too.
- **An import only adds.** It creates a new draft, or adds sections to a document and fills those that are still empty. It never changes a section with text.
- **The server keeps nothing until the last step.** The page sends the pasted texts again to store them, and they are read and checked again.

## 2026-12-31: several phrases and the document's buttons

- **Phrases typed on the import page stand over the ones in the answer,** because a chat may alter them. Without any, for example after reloading the page, those of the answer are used.
- **An import can add phrases to an open document,** after the ones it has. It never changes or repeats one. A new study with several phrases gets the "Integrado" type of analysis.
- **The document's buttons and save status are one element that moves:** at the head of the section list while it stands beside the text, over the editor otherwise. `document-actions.js` moves it and keeps `--actions-height`, which everything sticky below it uses. "Publicar" stays out of the menu on purpose.
- **In the section list only the list scrolls,** so the menu is not cut off and the buttons stay in view.
