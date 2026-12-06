# Student styles

The student layout serves committed Tailwind utilities from
`public/assets/css/student-utilities.css`. It does not run the Tailwind browser compiler.

After changing student views, JavaScript utility classes, or theme settings:

```powershell
npm ci
npm run build:student-css
```

Commit the generated CSS with the source changes. Node is required only for rebuilding
styles; PHP deployments can serve the committed file directly. Tailwind is pinned in
`package-lock.json`. Custom navigation/dialog styles live in `student-shell.css`;
messages and dashboard styles remain scoped to their own pages.

Use complete Tailwind class strings so the build can discover them. For classes
assembled from runtime values, use a fixed class map or safelist the possible values
in `tailwind.student.config.cjs`.
