import { defineConfig } from "vite";
import laravel from "laravel-vite-plugin";
import vue from "@vitejs/plugin-vue";
import AutoImport from "unplugin-auto-import/vite";
import Components from 'unplugin-vue-components/vite'
import tailwindcss from '@tailwindcss/vite'
import path from "path";

export default defineConfig({
    plugins: [
        tailwindcss(),
        laravel({
            input: ["resources/js/app.js"],
            refresh: true,
        }),
        vue(),
        AutoImport({
            imports: [
                "vue",
                "vue-router",
                "pinia",
            ],
            dts: "resources/js/auto-imports.d.ts",
        }),
        Components({
            dirs: ['resources/js/components'],
            dts: "resources/js/components.d.ts",
        }),
    ],
    resolve: {
        alias: {
            "@": path.resolve(__dirname, "resources/js"),
        },
    },
});
