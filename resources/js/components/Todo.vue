<script setup>
import { onMounted, ref } from "vue";
import TodoService from "@/services/TodoService";

import Button from "primevue/button";
import { Dialog, InputText, Checkbox, Textarea, Message, Toast } from "primevue";
import { useToast } from "primevue/usetoast";
import { zodResolver } from "@primevue/forms/resolvers/zod";
import { z } from "zod";
import { Form } from "@primevue/forms";

const toast = useToast();
const visible = ref(false);
const todos = ref([]);
const isEditing = ref(false);
const currentTodoId = ref(null);
const loading = ref(false);

const initialValues = ref({
    title: "",
    description: "",
});


const resolver = ref(
    zodResolver(
        z.object({
            title: z.string().min(1, { message: "Title is required." }),
            description: z.string().optional(),
        }),
    ),
);


// Fetch Todos
const fetchTodos = async () => {
    try {
        const response = await TodoService.getTodos();
        console.log('Fetch Todos Response:', response);
        todos.value = response.data || response; // Handle wrapped or unwrapped response
    } catch (error) {
        console.log(error);
    }
};

onMounted(() => {
    fetchTodos();
});

// Form Submit (Create or Update)
const onFormSubmit = async ({ valid, values }) => {
    if (valid) {
        loading.value = true;
        try {
            if (isEditing.value) {
                await TodoService.updateTodo(currentTodoId.value, values);
            } else {
                await TodoService.createTodo(values);
            }
            visible.value = false;
            fetchTodos();
        } catch (error) {
            console.log(error);
        } finally {
            loading.value = false;
        }
    }
};

// Open Modal for Add
const openAddModal = () => {
    isEditing.value = false;
    currentTodoId.value = null;
    initialValues.value = { title: "", description: "" };
    visible.value = true;
};

// Open Modal for Edit
const openEditModal = (todo) => {
    isEditing.value = true;
    currentTodoId.value = todo.id;
    initialValues.value = { title: todo.title, description: todo.description };
    visible.value = true;
};

// Toggle Completion
const toggleComplete = async (todo) => {
    try {
        await TodoService.updateTodo(todo.id, { ...todo, completed: !todo.completed });
        todo.completed = !todo.completed;
    } catch (error) {
         fetchTodos();
    }
};

// Delete Todo
const handleDelete = async (id) => {
    if (!confirm("Are you sure you want to delete this todo?")) return;

    try {
        await TodoService.deleteTodo(id);
        fetchTodos();
    } catch (error) {
        console.log(error);
    }
};
</script>
<template>
    <Toast />

  <div class="todo-container border px-6 m-3 w-1/2 rounded shadow">
            <div class="flex justify-between items-center mb-4 mt-4">
                 <h3 class="text-xl font-bold">My Todos</h3>
                <Button
                    label="Add Todo"
                    size="small"
                    icon="pi pi-plus"
                    @click="openAddModal"
                />
            </div>

            <table class="table-auto border-collapse md:border-seperate w-full">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="px-4 py-2 text-left">ID</th>
                        <th class="px-4 py-2 text-left">Title</th>
                        <th class="px-4 py-2 text-left">Description</th>
                        <th class="px-4 py-2 text-center">Completed</th>
                        <th class="px-4 py-2 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-if="todos.length === 0">
                        <td colspan="5" class="text-center py-4">No todos found. Add one!</td>
                    </tr>
                    <tr
                        v-for="(todo, index) in todos"
                        :key="todo.id"
                        class="border-t"
                    >
                        <td class="px-4 py-2 text-left">{{ index + 1 }}</td>
                        <td class="px-4 py-2 text-left" :class="todo.completed ? 'line-through' : ''">{{ todo.title }}</td>
                        <td class="px-4 py-2 text-left" :class="todo.completed ? 'line-through' : ''">{{ todo.description }}</td>
                        <td class="px-4 py-2 text-center">
                            <Checkbox :modelValue="!!todo.completed" binary @change="toggleComplete(todo)" />
                        </td>
                        <td class="px-4 py-2 text-center space-x-2" v-if="!todo.completed">
                             <Button
                                icon="pi pi-pencil"
                                class="p-button-rounded p-button-info p-button-text"
                                @click="openEditModal(todo)"
                                aria-label="Edit"
                            />
                             <Button
                                icon="pi pi-trash"
                                class="p-button-rounded p-button-danger p-button-text"
                                @click="handleDelete(todo.id)"
                                aria-label="Delete"
                            />
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <Dialog
            v-model:visible="visible"
            maximizable
            modal
            :header="isEditing ? 'Edit Todo' : 'Add New Todo'"
            :style="{ width: '30rem' }"
            :breakpoints="{ '1199px': '75vw', '575px': '90vw' }"
        >
            <div class="card flex justify-center w-full">
                <Form
                    v-slot="$form"
                    :resolver="resolver"
                    :initialValues="initialValues"
                    @submit="onFormSubmit"
                    class="flex flex-col gap-4 w-full"
                >
                    <div class="flex flex-col gap-1">
                        <label for="title" class="font-semibold">Title</label>
                        <InputText
                            name="title"
                            type="text"
                            placeholder="Enter todo title"
                            fluid
                        />
                        <Message
                            v-if="$form.title?.invalid"
                            severity="error"
                            size="small"
                            variant="simple"
                            >{{ $form.title.error?.message }}</Message
                        >
                    </div>
                    <div class="flex flex-col gap-1">
                         <label for="description" class="font-semibold">Description</label>
                        <Textarea
                            name="description"
                            placeholder="Enter description (optional)"
                            fluid
                            rows="3"
                        />
                        <Message
                            v-if="$form.description?.invalid"
                            severity="error"
                            size="small"
                            variant="simple"
                            >{{ $form.description.error?.message }}</Message
                        >
                    </div>
                    <div class="flex justify-end gap-2 mt-4">
                        <Button type="button" label="Cancel" severity="secondary" @click="visible = false" />
                        <Button type="submit" :label="isEditing ? 'Update' : 'Create'" />
                    </div>
                </Form>
            </div>
        </Dialog>
</template>
