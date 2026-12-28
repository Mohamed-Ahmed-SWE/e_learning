import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import path from "path";

export default defineConfig({
    plugins: [
        laravel({
            input: [
                "resources/css/app.css",
                "resources/css/home.css",
                "resources/css/site.css",
                "resources/css/style.css",
                "resources/sass/app.scss",
                "resources/js/app.js",
                "resources/js/forms.js",
            ],
            refresh: true,
        }),
    ],
    resolve: {
        alias: {
            "~fontawesome": path.resolve(
                __dirname,
                "node_modules/@fortawesome/fontawesome-free"
            ),
        },
    },
});
