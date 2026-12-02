import { createViteConfig } from "vite-config-factory";

const entries = {
    "css/site-overrides": "./source/sass/site-overrides.scss",
    "css/quick-search-rekai": "./source/sass/quick-search-rekai.scss",
    "js/site": "./source/js/site.js",
    "js/search-rekai": "./source/js/search-rekai.js",
    "js/quick-search-rekai": "./source/js/quick-search-rekai.js",
};

export default createViteConfig(entries, {
    outDir: "assets/dist",
    manifestFile: "manifest.json",
});
