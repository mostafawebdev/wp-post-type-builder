# Typewright

A WordPress plugin for the half hour before you know what a post type is called. You add "Book" in the admin, WordPress gives you a Books menu, an archive at `/book/`, a REST route and a block-editor entry, and you find out whether the shape is right by using it. When it settles, one button exports the same definitions as a PHP file you can keep in code.

The reason it exists: registering a post type is twelve lines of `register_post_type()` with twenty labels nobody remembers, and those twelve lines have to be written twice, once to try the thing and once properly. Typewright makes the trial the cheap part, and makes leaving the admin an export rather than a rewrite.

![The definitions screen](docs/screenshots/01-definitions.png)

## What it does

- **Post types from the admin.** Singular and plural name, key, editor features, hierarchical or flat, public or not, REST, archive, rewrite slug, menu icon, description.
- **Taxonomies from the admin,** hierarchical (like categories) or flat (like tags), attached to any number of the plugin's post types from the type's own screen.
- **Every label, generated.** `register_post_type()` wants about twenty strings. They are all derived from the two names you typed, so "All Books", "No books found" and "Search Books" cannot drift apart, and renaming the plural renames all of them at once.
- **Nothing written to the database.** Definitions live in one option and are registered on `init` at priority 5 on every request. Deactivating the plugin removes the post types cleanly; deleting it removes the definitions.
- **Keys are validated, not just sanitised.** `post`, `page`, `attachment` and the rest of WordPress's own keys are refused, as are keys another plugin already registered and keys that collide with a taxonomy. Post types and taxonomies share a namespace, so `genre` cannot be both.
- **Export to PHP.** A complete file of `register_post_type()` and `register_taxonomy()` calls with the labels written out in full, so the site keeps working after the plugin is gone. Shown on screen, copyable, and downloadable as `typewright-types.php`.
- **Errors survive the redirect.** A rejected form comes back with a real message, kept in a short-lived transient per user rather than in a URL full of escaped values.

![Adding a post type](docs/screenshots/02-type-form.png)

![The export screen](docs/screenshots/03-export.png)

## Stack

| Layer | Choice |
| --- | --- |
| CMS | WordPress 7.1.5, tested on a clean install |
| PHP | 8.1+ (written to the 7.4 floor in the plugin header, no 8-only syntax) |
| Storage | One option, `typewright_definitions` |
| Admin | Server-rendered screens, `admin-post.php` handlers, one small script |
| JS | Vanilla, no build step: slug suggestion, delete confirmation, copy button |
| Tests | `tests/test-typewright.php`, run inside a real WordPress install |

## Install

Copy the folder into `wp-content/plugins/wp-post-type-builder` and activate it. There is nothing to build.

```bash
git clone <this-repo> wp-content/plugins/wp-post-type-builder
wp plugin activate wp-post-type-builder
```

**Typewright** appears in the admin menu. Add a type, then look for it in the menu: the post type is registered on the next request.

## Tests

The tests run inside a real WordPress install, so what they check is what WordPress actually registers:

```bash
wp eval-file tests/test-typewright.php
```

53 checks, covering key sanitising and the reserved-word rules, saving and editing, label generation, what `register_post_type()` ends up with (`supports`, `show_in_rest`, `has_archive`, rewrite), taxonomy attachment, renaming a key, deleting, and the export: that it parses, and that it registers the same post type when it is evaluated on its own, including labels holding a quote, an ampersand, a backslash and a `</script>` tag.

Last run on a clean WordPress 7.1.5 install: **53 checks, 0 failed**.

## Layout

```
typewright.php                          plugin header, requires, init hook
includes/class-typewright-definitions.php  the store: sanitise, validate, save, delete
includes/class-typewright-labels.php    twenty labels from two names
includes/class-typewright-registrar.php register_post_type() and register_taxonomy() arguments
includes/class-typewright-exporter.php  definitions to a PHP file
includes/class-typewright-admin.php     menu, screens, four admin-post handlers
views/list.php                          the definitions table
views/type-form.php                     add or edit a post type
views/taxonomy-form.php                 add or edit a taxonomy
views/export.php                        the generated code, with a download button
assets/admin.css, assets/admin.js       styles and three small behaviours
uninstall.php                           deletes the option when the plugin is deleted
tests/test-typewright.php               the suite
```

## Decisions worth reading about

**One option instead of a custom table.** Two custom tables would be the obvious schema. One option is a better fit because the whole set is read on every request anyway, it is written rarely, and it makes export trivial: the export is a pure function of the option. It also means uninstalling leaves nothing behind, and a broken definition can be fixed by editing one option instead of a table.

**Registration, not migration.** The plugin never creates content or touches `wp_posts`. Registering a type changes how existing rows of that `post_type` are read, so removing a definition hides content without deleting it, and the confirmation text on Remove says exactly that.

**Validating against the live registry.** The plugin refuses a key that another plugin registered, which means validation has to look at `post_type_exists()` and `taxonomy_exists()`, not only at its own list. Editing an existing definition has to be allowed through that check, because the type being edited is, by then, registered. That is the one case where the stored key wins over the registry, and it is the reason `validate_slug()` takes the key being edited.

**Labels as data, not as a callback.** The exported file writes all twenty labels out. It is more verbose than exporting a name pair and calling a label builder, but it means the export has no dependency on the plugin, and the file a developer reads is the file WordPress runs.

**Quoted array keys in the export.** WordPress argument names include `public` and `static`, which are PHP reserved words. `array( public => true )` is a parse error; `array( 'public' => true )` is not. The exporter quotes every key rather than keeping an allowlist of safe ones, because the allowlist is the kind of thing that goes stale.

**Errors in a transient, not in the query string.** A rejected form redirects back with the message stored per user for two minutes. The alternative, `?error=The+key+%22post%22+is+reserved`, puts a half-escaped version of the user's input in the URL, in the browser history and in the server log.

**A taxonomy with nothing attached falls back to posts.** WordPress will register a taxonomy with an empty object-type list, but it then appears nowhere in the admin, which looks like a bug. Falling back to `post` keeps it visible and editable while it is being set up. The export writes the same fallback, so the two agree.

## Notes and limits

- The screenshots are from a local install with three fictional definitions (Books, Recipes, Jobs) and two taxonomies (Genres, Cuisines). No client content, no real data.
- Changing the key of a type that already has content detaches that content: the rows stay in `wp_posts` under the old key. The form warns about this; the plugin does not migrate content between keys.
- Multisite: definitions are per site, stored in that site's options.
- The plugin does not create archive templates. A block theme will render the archive with its generic template, which is usually the right starting point.

## License

MIT. See [LICENSE](LICENSE).
