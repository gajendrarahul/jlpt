<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import Todo from "./Todo.vue";

const router = useRouter();
const auth = useAuthStore();

const loading = ref(false);
async function handleLogout() {
    loading.value = true;
    try {
        await auth.logout();
        router.push("/login");
    } catch (error) {
        alert("Logout failed.");
    } finally {
        loading.value = false;
    }
}
</script>

<template>
    <div class="main-container flex flex-col items-center space-y-6 mt-10">
        <div
            class="dashboard-container border p-6 rounded shadow flex w-full justify-between items-center"
        >
            <div class="info-section flex-grow justify-start text-left">
                <h2>Welcome, {{ auth.user?.name || "User" }}</h2>
                <p>Email: {{ auth.user?.email }}</p>
            </div>
            <button
                class="border rounded-sm bg-gray-900 p-1 font-bold text-white hover:bg-red-700 transition delay-150 duration-300 ease-in-out hover:-translate-y-1 hover:scale-110"
                @click="handleLogout"
                :disabled="loading"
            >
                {{ loading ? "Logging out..." : "Logout" }}
            </button>
        </div>
        <div class="jlpt-link-container">
            <button
                class="border rounded-sm bg-blue-600 p-3 font-bold text-white hover:bg-blue-700 transition delay-150 duration-300 ease-in-out hover:-translate-y-1 hover:scale-110"
                @click="router.push('/jlpt')"
            >
                📝 Take JLPT Mock Test
            </button>
        </div>
        <Todo />
    </div>
</template>

<style scoped>
.dashboard-container {
    max-width: 800px;
    margin: 2rem auto;
    text-align: center;
}
.todo-container {
    max-width: 800px;
    width: 100%;
}
</style>
