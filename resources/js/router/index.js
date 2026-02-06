import { createRouter, createWebHistory } from "vue-router";
import { useAuthStore } from "@/stores/auth";

const routes = [
    {
        path: "/login",
        component: () => import("@/components/Login.vue"),
        meta: { guest: true },
    },
    {
        path: "/register",
        component: () => import("@/components/Register.vue"),
        meta: { guest: true },
    },
    {
        path: "/",
        component: () => import("@/components/Dashboard.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/jlpt",
        name: "JlptDashboard",
        component: () => import("@/pages/JlptDashboard.vue"),
        meta: { requiresAuth: true },
    },
    {
        path: "/jlpt/exam",
        name: "JlptExam",
        component: () => import("@/pages/JlptExam.vue"),
        meta: { requiresAuth: true },
        props: true,
    },
    {
        path: "/jlpt/result/:score/:level/:breakdown",
        name: "JlptResult",
        component: () => import("@/pages/JlptResult.vue"),
        meta: { requiresAuth: true },
        props: true,
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
});

router.beforeEach(async (to, from, next) => {
    const auth = useAuthStore();

    // Attempt to restore session if token exists but user is not loaded
    if (auth.token && !auth.user) {
        await auth.fetchUser();
    }

    if (to.meta.requiresAuth && !auth.isLoggedIn) {
        return next("/login");
    }

    if (to.meta.guest && auth.isLoggedIn) {
        return next("/");
    }

    next();
});

export default router;
