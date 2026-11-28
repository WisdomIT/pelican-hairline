# Hairline

A shadowless, hairline-bordered, high-density theme for **Pelican Panel**.

Hairline removes every drop shadow and separates surfaces with 1px borders instead,
then tightens spacing across the panel. Card grids that show a handful of values become
compact tables. The result is closer to a network-appliance console than to a
consumer dashboard: more information per screen, less chrome.

![Console](https://raw.githubusercontent.com/WisdomIT/pelican-hairline/main/screenshots/console.png)

<details>
<summary><b>More screenshots</b></summary>

**Server list** — status as a text badge, resource bars thinned down

![Server list](https://raw.githubusercontent.com/WisdomIT/pelican-hairline/main/screenshots/server-list.png)

**Files** — ~35px rows instead of ~56px, action icons unified

![Files](https://raw.githubusercontent.com/WisdomIT/pelican-hairline/main/screenshots/files.png)

**Startup** — server variables as label/value rows instead of a grid of cards

![Startup](https://raw.githubusercontent.com/WisdomIT/pelican-hairline/main/screenshots/startup.png)

**Admin** — the theme covers the admin panel too

![Admin eggs](https://raw.githubusercontent.com/WisdomIT/pelican-hairline/main/screenshots/admin-eggs.png)

</details>

---

## What is Pelican Panel?

[Pelican](https://pelican.dev) is a free, open-source **game server control panel**.
It gives you a web interface to create and manage game servers — Minecraft, Terraria,
Palworld, Valheim, Enshrouded, Factorio and many more — with each server running in its
own isolated Docker container.

**Plugins** extend the panel without modifying any of its core files, and the
**[Pelican Hub](https://hub.pelican.dev/plugins)** is the official marketplace where you
find and install them. A *theme* is a plugin whose job is purely how the panel looks.

If you don't run a Pelican Panel, this repository won't be useful to you on its own.

---

## What it changes

| Area | Before | After |
|---|---|---|
| Type | 14px, no Hangul webfont | 13px base, Pretendard Variable (covers Latin + Hangul) |
| Surfaces | shadows, 12px radius | no shadows, 1px hairline borders, 6px radius |
| Sidebar | gray, roomy items | white with a border, compact items and group headers |
| Table rows | ~56px tall | ~35px, with icon sizes unified |
| Stat widgets | large number cards | label-above / value-below cells in a bordered table |
| Console header | six stat cards | one property table (name, status, address, CPU, memory, disk) |
| Command input | page background | dark, matching the terminal |
| Terminal | browser default monospace | resolves the panel's `--font-mono` |
| Startup / Settings | grids of cards | label-left / value-right rows |
| Health page | two-column cards | one hairline list |

Light and dark modes are both styled; light is the primary target.

## Install

**From the Hub** — find *Hairline* in the plugin list and install it.

**Manually** — download this repository, then either:

- use the **Import** button on the panel's plugin list to upload the folder as a zip,
  then press **Install**; or
- copy the folder into `plugins/` inside your panel directory
  (`/var/www/pelican/plugins` by default) and run:

  ```bash
  php artisan p:plugin:install
  ```

The folder name must stay `hairline-theme` — Pelican requires it to match the `id` in
`plugin.json`.

> Plugin installs run in the background, so give it a few seconds. If nothing happens,
> check that your queue worker is running.

## Turning it on

Installing the plugin does not change how the panel looks. Hairline is a **switchable
theme**: it applies only for people it is selected for.

- **For everyone** — on the plugin list, use the theme's *Set as default* action (or set
  `FILAMENT_DEFAULT_THEME=hairline-theme` in the panel's environment). Add
  `FILAMENT_FORCE_THEME=true` to remove the per-user choice.
- **For yourself** — pick *Hairline* in the theme selector in the user menu or on your
  profile.

Anyone who picks another theme, or *No theme*, gets the stock panel back in full — colours,
styles, server cards and the console overview table switch together.

> **Upgrading from 0.1.x.** That version applied to everyone as soon as it was enabled.
> When you update through the panel, Hairline makes itself the default theme once, so the
> panel looks the same before and after. It does this only if the plugin was enabled and
> no default theme was set; it never overrides a default you chose. If you upgraded by
> copying files instead, set the default theme yourself as described above.

## Requirements

- Pelican Panel `v1.0.0-rc.3` or newer (the theme contract was introduced there). For
  beta panels use Hairline `0.1.x`
- Tested on `v1.0.0-rc.4`
- The three overridden core views were last diffed against `v1.0.0-rc.4`
- Nothing to build yourself — the panel compiles the stylesheet when it installs or updates
  the plugin

## Uninstall

Disable or remove the plugin. The panel returns to its stock appearance immediately —
Hairline never modifies core files.

## Good to know

- **Webfont.** The theme loads *Pretendard Variable* from jsDelivr. The stock panel font
  has no Hangul glyphs, so Korean text falls back to a system font and looks unrelated to
  the Latin text. If your panel must not reach external CDNs, remove the `@import` at the
  top of `resources/css/theme.css`; everything else still works.
- **Charts.** The CPU / memory / network charts on the console page keep their stock
  appearance. Chart.js is bundled inside an Alpine component with no global handle, so a
  theme cannot reach its options.
- **Terminal font.** The theme sets the console terminal font from the panel's
  `--font-mono`. This takes precedence over the per-user *Console Font* profile setting.
- **Docker and rebuilt containers.** The compiled stylesheet lives in the panel's
  `public/build`, which is part of the container image. When the container is recreated
  the compiled file is gone; Hairline then serves the same CSS inline, so nothing breaks —
  it just is not cached by the browser. Reinstalling or updating the plugin compiles it
  again.
- **Three core views are replaced** (both server-card views and the health page) because
  their layout cannot be reached from CSS alone. A major panel upgrade may need these
  re-checked against the originals.

## Contributing

Notes on how the theme is put together — and the measured pitfalls behind several of its
rules — are in [CONTRIBUTING.md](CONTRIBUTING.md).

## License

[MIT](LICENSE)
