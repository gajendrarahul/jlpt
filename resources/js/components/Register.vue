<script setup>
import { ref } from "vue";
import { useRouter } from "vue-router";
import { useAuthStore } from "@/stores/auth";
import { Form, Field, ErrorMessage } from "vee-validate";
import {
    default as apiService,
    ValidationError,
    AuthenticationError,
    NetworkError,
    ServerError,
} from "@/services/api";

const router = useRouter();
const auth = useAuthStore();

const message = ref("");
const isSubmitting = ref(false);

const handleRegister = async (values, { setErrors }) => {
    isSubmitting.value = true;
    message.value = "";

    try {
        await apiService.post("/register", {
            name: values.name,
            email: values.email,
            password: values.password,
            password_confirmation: values.password_confirmation,
        });

        router.push("/login");
    } catch (error) {
        if (error instanceof ValidationError) {
            // Set server-side validation errors
            setErrors(error.validationErrors);
        } else if (error instanceof AuthenticationError) {
            message.value =
                "Registration failed due to authentication issue. Please try again.";
        } else if (error instanceof NetworkError) {
            message.value =
                "Connection failed. Please check your internet connection and try again.";
        } else if (error instanceof ServerError) {
            message.value =
                "Server is temporarily unavailable. Please try again later.";
        } else {
            message.value =
                error.message || "Registration failed. Please try again.";
        }
    } finally {
        isSubmitting.value = false;
    }
};
</script>
<template>
    <div class="auth-container flex flex-col ">
        <h2
            class="text-3xl flex flex-col m-auto underline outline p-3 outline-offset-2 rounded-md mb-4"
        >
            Register
        </h2>
        <Form @submit="handleRegister" class="auth-form" v-slot="{ errors }">
            <div class="form-group">
                <Field
                    name="name"
                    type="text"
                    placeholder="Name"
                    :class="{ error: errors.name }"
                    rules="required|min:2"
                />
                <ErrorMessage name="name" class="field-error" />
            </div>
            <div class="form-group">
                <Field
                    name="email"
                    type="email"
                    placeholder="Email"
                    :class="{ error: errors.email }"
                    rules="required|email"
                />
                <ErrorMessage name="email" class="field-error" />
            </div>
            <div class="form-group">
                <Field
                    name="password"
                    type="password"
                    placeholder="Password"
                    :class="{ error: errors.password }"
                    rules="required|min:8"
                />
                <ErrorMessage name="password" class="field-error" />
            </div>
            <div class="form-group">
                <Field
                    name="password_confirmation"
                    type="password"
                    placeholder="Confirm Password"
                    :class="{ error: errors.password_confirmation }"
                    rules="required|confirmed:password"
                    as="input"
                />
                <ErrorMessage
                    name="password_confirmation"
                    class="field-error"
                />
            </div>
            <button type="submit" :disabled="isSubmitting">
                {{ isSubmitting ? "Registering..." : "Register" }}
            </button>
        </Form>
        <p v-if="message" class="message">{{ message }}</p>
        <p>
            Already have an account?
            <router-link to="/login">Login here</router-link>
        </p>
    </div>
</template>

<style scoped>
.auth-container {
    max-width: 400px;
    margin: 2rem auto;
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.auth-form {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}

.form-group {
    display: flex;
    flex-direction: column;
    gap: 0.25rem;
}

input {
    padding: 0.5rem;
    font-size: 1rem;
    border: 1px solid #ccc;
    border-radius: 4px;
    transition: border-color 0.2s ease;
}

input:focus {
    outline: none;
    border-color: #007bff;
}

input.error {
    border-color: #dc3545;
    background-color: #fff5f5;
}

.field-error {
    color: #dc3545;
    font-size: 0.875rem;
    margin: 0;
    animation: fadeIn 0.2s ease-in;
}

@keyframes fadeIn {
    from {
        opacity: 0;
        transform: translateY(-5px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

button {
    padding: 0.6rem;
    font-size: 1rem;
    cursor: pointer;
    background-color: #007bff;
    color: white;
    border: none;
    border-radius: 4px;
    transition: background-color 0.2s ease;
}

button:hover:not(:disabled) {
    background-color: #0056b3;
}

button:disabled {
    background-color: #6c757d;
    cursor: not-allowed;
}

.message {
    color: red;
    text-align: center;
    padding: 0.5rem;
    background-color: #f8d7da;
    border: 1px solid #f5c6cb;
    border-radius: 4px;
}
</style>
