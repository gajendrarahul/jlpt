import apiService from "./api";

class TodoService {
    getTodos() {
        return apiService.get("/todos");
    }

    createTodo(todo) {
        return apiService.post("/todos", todo);
    }

    updateTodo(id, todo) {
        return apiService.put(`/todos/${id}`, todo);
    }

    deleteTodo(id) {
        return apiService.delete(`/todos/${id}`);
    }
}

export default new TodoService();
