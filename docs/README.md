# ImageZen website

The documentation site, built with [Docusaurus](https://docusaurus.io/) and published to
https://sergix44.github.io/imagezen/ by `.github/workflows/docs-build.yml` on every push to `master` that touches
`docs/`.

## Develop

```bash
yarn install
yarn start   # dev server with live reload at http://localhost:3000/imagezen/
yarn build   # production build in build/
yarn serve   # serve the production build
```

`yarn start` does not generate the agent files below: run `yarn build && yarn serve` to check them.

## Layout

- `docs/`: the guides, listed in the `docs` sidebar.
- `docs/alterations/`: one page per `Image` method, grouped in the `methods` sidebar by `methodGroups` in
  `sidebars.js`. A page missing from `methodGroups` shows up under "Other".
- `src/pages/index.js`: the homepage. `src/components/MethodPreview` is its method preview.
- `src/css/custom.css`: the theme. Its colors come from the logo.

## Method pages

`generator.php`, in the repository root, writes a page for each public method of `Image` from its docblock. It skips
pages whose front matter has `_modified_: true`, so set that after editing a page by hand. Add a new page to
`methodGroups` in `sidebars.js`.

```bash
php generator.php
```

## Files for AI agents

[docusaurus-plugin-llms](https://github.com/rachfop/docusaurus-plugin-llms) writes these at build time:

- `llms.txt`: an index of every page, with its description, in sidebar order.
- `llms-full.txt`: every page in one Markdown file.
- `docs/**/*.md`: each page as Markdown, next to its HTML.

Each page's summary comes from its `description` front matter, or else its first paragraph. The introduction of
`llms.txt` is `rootContent` in `docusaurus.config.js`: keep its key facts in step with the library.

## Images

`static/img/logo.png` is the source of every other image. The homepage previews, the navbar mark, the favicon and the
social card are rendered from it with ImageZen itself:

```bash
php docs/scripts/generate-images.php            # from the repository root, with the first available backend
php -d ffi.enable=true -d zend.max_allowed_stack_size=-1 docs/scripts/generate-images.php vips
```

The method calls of the previews are listed twice, in the script and in `src/components/MethodPreview/index.js`:
change both together.
