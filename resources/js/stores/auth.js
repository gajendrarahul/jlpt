import { defineStore } from "pinia";
import apiService, { AuthenticationError } from "@/services/api";

export const useAuthStore = defineStore("auth", {
    state: () => ({
        user: null,
        token: localStorage.getItem("token") || null,
    }),

    getters: {
        isLoggedIn: (state) => !!state.user && !!state.token,
    },

    actions: {
        setUser(response) {
            this.user = response.user ?? null;
            this.token = response.token ?? null;

            if (this.token) {
                localStorage.setItem("token", this.token);
            } else {
                localStorage.removeItem("token");
            }
        },

        async fetchUser() {
            if (!this.token) {
                this.user = null;
                return;
            }

            try {
                const data = await apiService.get("/user");
                this.user = data.data; // data seems to be wrapped in data property by Resource or just result
            } catch (error) {
                if (error instanceof AuthenticationError) {
                    // Clear auth state on authentication errors
                    this.user = null;
                    this.token = null;
                    localStorage.removeItem("token");
                } else {
                    console.error("Failed to fetch user:", error);
                    // Do NOT clear token on network errors or server errors, only on explicit auth failures
                }
            }
        },

        async logout() {
            if (!this.token) return;

            try {
                await apiService.post("/logout");
            } catch (error) {
                console.error("Logout error:", error);
                // Continue with local logout even if API call fails
            }

            this.user = null;
            this.token = null;
            localStorage.removeItem("token");
        },
    },
});
