<template>
    <div class="max-w-4xl mx-auto p-5">
        <h1 class="text-3xl font-bold text-center text-gray-800 mb-8">JLPT Mock Test</h1>

        <div class="mb-10">
            <h2 class="text-xl font-semibold mb-5">Select Your Level</h2>
            <div class="flex flex-wrap gap-4 justify-center">
                <button
                    v-for="level in levels"
                    :key="level"
                    @click="startExam(level)"
                    class="px-8 py-4 text-lg font-bold bg-gradient-to-r from-blue-500 to-purple-600 text-white border-none rounded-lg cursor-pointer transition-all hover:-translate-y-0.5 hover:shadow-lg active:scale-95"
                >
                    {{ level }}
                </button>
            </div>
        </div>

        <div class="mt-10" v-if="history.length > 0">
            <h2 class="text-xl font-semibold mb-4">Your Exam History</h2>
            <div class="overflow-x-auto">
                <table class="w-full border-collapse mt-5">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="p-3 text-left font-bold border-b border-gray-300">Level</th>
                            <th class="p-3 text-left font-bold border-b border-gray-300">Score</th>
                            <th class="p-3 text-left font-bold border-b border-gray-300">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="exam in history" :key="exam.id" class="hover:bg-gray-50">
                            <td class="p-3 border-b border-gray-200">{{ exam.level }}</td>
                            <td class="p-3 border-b border-gray-200">{{ exam.total_score }}</td>
                            <td class="p-3 border-b border-gray-200">{{ formatDate(exam.completed_at) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import jlptService from '../services/jlptService';

const router = useRouter();
const levels = ['N5', 'N4', 'N3', 'N2', 'N1'];
const history = ref([]);

const loadHistory = async () => {
    try {
        const response = await jlptService.getHistory();
        history.value = response;
    } catch (error) {
        console.error('Failed to load history:', error);
    }
};

const startExam = async (level) => {
    try {
        const response = await jlptService.startExam(level);

        // Store exam data in sessionStorage since route params can't handle complex objects
        sessionStorage.setItem('jlpt_exam_data', JSON.stringify({
            sessionId: response.session_id,
            questions: response.questions,
            level: level
        }));

        router.push({ name: 'JlptExam' });
    } catch (error) {
        console.error('Failed to start exam:', error);
        alert('Failed to start exam. Please try again.');
    }
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString();
};

onMounted(() => {
    loadHistory();
});
</script>
