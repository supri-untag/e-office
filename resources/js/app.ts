import { createInertiaApp } from "@inertiajs/vue3";
import { createApp, h, type DefineComponent } from "vue";
const pages = import.meta.glob("./pages/**/*.vue");
const appName = import.meta.env.VITE_APP_NAME || "SIPADU";
const theme = localStorage.getItem("eoffice-theme");
document.documentElement.classList.toggle("dark", theme === "dark");
void createInertiaApp({
    title: (title) => `${title ? title + " · " : ""}${appName}`,
    resolve: async (name) =>
        ((await pages[`./pages/${name}.vue`]()) as { default: DefineComponent })
            .default,
    setup({ el, App, props, plugin }) {
        createApp({ render: () => h(App, props) })
            .use(plugin)
            .mount(el);
    },
    progress: { color: "#4f6bed" },
});
