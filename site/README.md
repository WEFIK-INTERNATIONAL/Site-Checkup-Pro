# Site Checkup website

The website at https://sitecheckup.wefik.world. Vercel builds it from `vercel.json` in the repository root on every push to `main`.

- `npm ci && npm run dev` in this folder serves it at http://localhost:4173.
- Version, checks, questions and changelog are read from `readme.txt` and `includes/class-task-registry.php`, so a plugin release updates the site.
- `src/home.mjs` and `src/pages.mjs` hold the text, `src/style.css` the design, `src/main.js` the motion.
- This folder is never part of the plugin zip (see `.distignore`).
