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
                    :disabled="!isUnlocked(level)"
                    :class="[
                        'px-8 py-4 text-lg font-bold border-none rounded-lg transition-all relative group',
                        isUnlocked(level)
                            ? 'bg-gradient-to-r from-blue-500 to-purple-600 text-white cursor-pointer hover:-translate-y-0.5 hover:shadow-lg active:scale-95'
                            : 'bg-gray-200 text-gray-400 cursor-not-allowed grayscale'
                    ]"
                >
                    <span class="flex items-center gap-2">
                        {{ level }}
                        <span v-if="!isUnlocked(level)" class="text-sm">🔒</span>
                    </span>
                    <div v-if="!isUnlocked(level)" class="absolute -top-10 left-1/2 -translate-x-1/2 bg-gray-800 text-white text-xs py-1 px-2 rounded opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap">
                        Pass {{ levels[levels.indexOf(level) - 1] }} to unlock
                    </div>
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
                            <th class="p-3 text-left font-bold border-b border-gray-300">Status</th>
                            <th class="p-3 text-left font-bold border-b border-gray-300">Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="exam in history" :key="exam.id" class="hover:bg-gray-50">
                            <td class="p-3 border-b border-gray-200 font-bold text-indigo-600">{{ exam.level }}</td>
                            <td class="p-3 border-b border-gray-200">{{ exam.total_score }} / 30</td>
                            <td class="p-3 border-b border-gray-200">
                                <span :class="[
                                    'px-2 py-1 rounded text-xs font-bold uppercase',
                                    exam.status === 'passed' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'
                                ]">
                                    {{ exam.status }}
                                </span>
                            </td>
                            <td class="p-3 border-b border-gray-200 text-gray-500">{{ formatDate(exam.completed_at) }}</td>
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
const unlockedLevels = ref(['N5']);

const loadData = async () => {
    try {
        const [historyRes, unlockedRes] = await Promise.all([
            jlptService.getHistory(),
            jlptService.getUnlockedLevels()
        ]);
        history.value = historyRes;
        unlockedLevels.value = unlockedRes;
    } catch (error) {
        console.error('Failed to load data:', error);
    }
};

const isUnlocked = (level) => {
    return unlockedLevels.value.includes(level);
};

const startExam = async (level) => {
    if (!isUnlocked(level)) return;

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
        if (error.response && error.response.status === 403) {
            alert(error.response.data.message);
        } else {
            alert('Failed to start exam. Please try again.');
        }
    }
};

const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString();
};

onMounted(() => {
    loadData();
});
</script>
