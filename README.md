# Letterpress for Laravel: the Documentation

- [Guide](index.md): from the installation to sending
- [Components](components.md): every tag, and the CSS it reads

| Package | |
|---|---|
| `typefoundry/letterpress-laravel` | Laravel: builds and sends the emails, in production too |
| `typefoundry/letterpress-laravel-dev` | Laravel, dev only: the preview, the commands |
| `typefoundry/letterpress-blade` | Blade, without a framework |

Symfony and Twig have a documentation of their own, `typefoundry/letterpress-twig-docs`.

## The site

```bash
composer install
composer build      # dist/, open dist/index.html
composer test       # the examples have no warnings, no link is broken
```

`dist/` is static files with relative links: put it on any hosting, in any directory. The CI builds it for
each push, the artifact `site`, and publishes `main` on GitHub Pages. `src/SiteBuilder.php`
makes the site from the Markdown: do not edit `dist/`.
