import { defineRule } from "vee-validate";

// Define common validation rules
defineRule("required", (value) => {
    if (!value || (typeof value === "string" && !value.trim().length)) {
        return "This field is required";
    }
    return true;
});

defineRule("email", (value) => {
    if (!value || !value.length) {
        return true; // Let required rule handle empty values
    }
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(value)) {
        return "Please enter a valid email address";
    }
    return true;
});

defineRule("min", (value, [length]) => {
    if (!value || !value.length) {
        return true; // Let required rule handle empty values
    }
    if (value.length < length) {
        return `This field must be at least ${length} characters`;
    }
    return true;
});

defineRule("confirmed", (value, [fieldName], context) => {
    if (!value) {
        return true; // Let required rule handle empty values
    }
    const targetField = context.form[fieldName];
    if (value !== targetField) {
        return "Passwords do not match";
    }
    return true;
});
