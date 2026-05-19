# Zephyrus Inertia Demo App

This repository is a small demo app for validating Inertia support in Zephyrus with Vue.

It proves that Zephyrus can:

- register an Inertia root view through `ApplicationBuilder::withInertia()`
- render the first browser visit with a PHP root shell
- expose the Inertia `data-page` payload
- resolve a Vue page component from `app/Views/Pages`
- pass PHP props into the Vue component

The main demo route is:

```txt
http://localhost/inertia
```

The standard Zephyrus welcome route is still available at:

```txt
http://localhost/
```

## Repository Layout

```txt
public/
  inertia.php          # Inertia root shell rendered by PHP
app/
  Controllers/
    HomeController.php # Demo routes
  Models/
    Core/
      Kernel.php       # ApplicationBuilder setup
  Views/
    app.js             # Vite source entry
    Pages/
      Home.vue         # Inertia page component
```

## Framework Checkout

This demo is meant to run against a local Zephyrus framework checkout, usually the branch from the related framework PR.

The expected local layout is:

```txt
parent-directory/
  my-app/          # this demo app
  zephyrus-core/   # local Zephyrus core checkout
```

`composer.json` uses a path repository:

```json
{
  "repositories": [
    {
      "name": "local-core",
      "type": "path",
      "url": "../zephyrus-core",
      "options": {
        "symlink": true
      }
    }
  ]
}
```

`docker-compose.yml` also mounts `../zephyrus-core` into the PHP container. If your framework checkout lives somewhere else, update both the Composer path repository and the Docker volume.

## Prerequisites

- Docker and Docker Compose
- A local `zephyrus-core` checkout on the framework branch being reviewed
- Composer, or the ability to run Composer inside the PHP container
- Bun only if you want to run Vite outside Docker

The Docker PHP image uses PHP 8.5 because the Inertia adapter work currently requires it.

## Fresh Clone Setup

From the demo app directory:

```sh
cp .env.example .env
```

Install PHP dependencies. If you have a compatible PHP/Composer setup locally:

```sh
composer install
```

Or run Composer through the Docker PHP container:

```sh
docker compose run --rm webserver composer install
```

Start the app:

```sh
docker compose up
```

The Vite service runs `bun install` and `bun run dev` automatically.

Open:

```txt
http://localhost/inertia
```

## Success Criteria

The demo is working when `/inertia` shows the Vue-powered Zephyrus Inertia page.

You should see:

- the page title `Zephyrus x Inertia`
- runtime details including the PHP version
- protocol checks marked `OK`
- text confirming that `app/Views/Pages/Home.vue` was selected and hydrated with PHP props

In the browser HTML for the first visit, the root element should include an Inertia `data-page` payload. After the Vue app mounts, the page should behave as a normal Inertia/Vue page.

## Inertia Setup Notes

### 1. Register the Inertia Root View

In the application kernel, register the Inertia root shell with the application builder:

```php
<?php

$builder = ApplicationBuilder::create()
    ->withConfiguration($this->config, basePath: ROOT_DIR)
    ->withRouter($router)
    ->withInertia(ROOT_DIR . '/public/inertia.php');
```

The root view is the PHP shell used for the first full browser visit. Later Inertia visits receive JSON.

### 2. Create the Root Shell

Create `public/inertia.php`:

```html
<?php

declare(strict_types=1);

?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <script src="https://cdn.tailwindcss.com"></script>
    <?= vite() ?>
    <?= inertia_head() ?>
</head>

<body class="bg-gray-50 text-gray-900 antialiased">
    <?= inertia_app() ?>
</body>

</html>
```

The important pieces are:

- `inertia_head()` renders initial head content such as the first page title.
- `inertia_app()` renders the root `<div id="app" data-page="..."></div>`.
- `vite()` renders the app resources.

### 3. Install Frontend Dependencies

Install the frontend dependencies listed in the Inertia client-side setup documentation:

```sh
bun add vue @vitejs/plugin-vue @inertiajs/vue3 @inertiajs/vite
```

This demo uses Vue, so it needs Vue, the Vue Vite plugin, the Inertia Vue adapter, and the Inertia Vite plugin.

### 4. Configure Vite

Create `vite.config.js`:

```js
import inertia from '@inertiajs/vite';
import vue from '@vitejs/plugin-vue';
import { defineConfig } from 'vite';

export default defineConfig({
  plugins: [vue(), inertia()],
  publicDir: false,
  server: {
    host: '0.0.0.0',
    port: 5173,
    strictPort: true,
    hmr: {
      host: 'localhost',
      port: 5173,
    },
  },
  build: {
    manifest: true,
    outDir: 'public/build',
    emptyOutDir: true,
    rollupOptions: {
      input: 'app/Views/app.js',
    },
  },
});
```

`app/Views/app.js` is source code. Vite compiles it and any `.vue` files it imports.

### 5. Create the Inertia Vue Entry

Create `app/Views/app.js`:

```js
import { createInertiaApp } from '@inertiajs/vue3';
import { createApp, h } from 'vue';

const pages = import.meta.glob('./Pages/**/*.vue', { eager: true });

createInertiaApp({
  resolve: name => {
    const page = pages[`./Pages/${name}.vue`];

    if (!page) {
      throw new Error(`Inertia page not found: app/Views/Pages/${name}.vue`);
    }

    return page.default ?? page;
  },

  setup({ el, App, props, plugin }) {
    createApp({ render: () => h(App, props) })
      .use(plugin)
      .mount(el);
  },
});
```

This means that `$this->inertia('Home')` maps to `app/Views/Pages/Home.vue`.
