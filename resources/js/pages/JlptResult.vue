<template>
    <div class="flex justify-center items-center min-h-[80vh] p-5">
        <div class="bg-white p-12 rounded-2xl shadow-2xl text-center max-w-lg w-full border border-gray-100">
            <h1 class="text-3xl font-extrabold text-gray-800 mb-8 tracking-tight">Exam Complete!</h1>
            <div class="my-10">
                <div class="inline-flex flex-col items-center justify-center w-52 h-52 rounded-full bg-gradient-to-br from-indigo-500 via-purple-600 to-indigo-700 text-white shadow-2xl transform transition-transform hover:scale-105">
                    <span class="text-7xl font-black leading-none">{{ score }}</span>
                    <span class="text-lg font-medium opacity-90 mt-2">Points</span>
                </div>
            </div>
            <p class="text-2xl font-semibold text-gray-600 mb-6">{{ level }} Level</p>

            <div class="mb-10 text-left bg-indigo-50 p-6 rounded-2xl border border-indigo-100">
                <h3 class="text-lg font-bold text-indigo-900 mb-4 border-b border-indigo-200 pb-2 flex items-center">
                    <span class="mr-2">📊</span> Sectional Breakdown
                </h3>
                <div class="space-y-4">
                    <div v-for="(score, section) in formattedBreakdown" :key="section" class="flex justify-between items-center group">
                        <span class="text-gray-700 font-medium group-hover:text-indigo-600 transition-colors">{{ formatSectionLabel(section) }}</span>
                        <div class="flex items-center">
                            <span class="text-xl font-bold text-gray-800">{{ score }}</span>
                            <span class="text-sm text-gray-400 ml-1">pts</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <button
                    @click="goToDashboard"
                    class="px-8 py-4 text-base font-bold bg-gray-100 text-gray-700 rounded-xl cursor-pointer transition-all duration-200 hover:bg-gray-200 hover:shadow-md active:scale-95 shadow-sm"
                >
                    Back to Dashboard
                </button>
                <button
                    @click="retakeExam"
                    class="px-8 py-4 text-base font-bold bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl cursor-pointer transition-all duration-200 hover:from-indigo-700 hover:to-purple-700 hover:shadow-lg active:scale-95 shadow-md"
                >
                    Retake Exam
                </button>
            </div>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter, useRoute } from 'vue-router';
import jlptService from '../services/jlptService';

const router = useRouter();
const route = useRoute();

// Get score and level from route params
const score = ref(Number(route.params.score || 0));
const level = ref('');

const breakdown = ref(route.params.breakdown ? JSON.parse(typeof route.params.breakdown === 'string' ? route.params.breakdown : JSON.stringify(route.params.breakdown)) : {});

onMounted(() => {
    console.log('Result Page mounted. Received score:', score.value, 'breakdown:', breakdown.value);
    // Try to get level from route params first, then from sessionStorage
    if (route.params.level) {
        level.value = route.params.level;
        // Store for future reference
        sessionStorage.setItem('jlpt_last_level', route.params.level);
    } else {
        // Fallback to last level
        level.value = sessionStorage.getItem('jlpt_last_level') || 'N5';
    }
});

const formattedBreakdown = computed(() => {
    return breakdown.value || {};
});

const formatSectionLabel = (key) => {
    const labels = {
        'language_knowledge': 'Language Knowledge (Vocab/Grammar)',
        'reading': 'Reading',
        'listening': 'Listening',
        'language_knowledge_reading': 'Language Knowledge & Reading'
    };
    return labels[key] || key.charAt(0).toUpperCase() + key.slice(1).replace(/_/g, ' ');
};

const goToDashboard = () => {
    router.push({ name: 'JlptDashboard' });
};

const retakeExam = async () => {
    try {
        const response = await jlptService.startExam(level.value);

        // Store exam data in sessionStorage
        sessionStorage.setItem('jlpt_exam_data', JSON.stringify({
            sessionId: response.session_id,
            questions: response.questions,
            level: level.value
        }));

        router.push({ name: 'JlptExam' });
    } catch (error) {
        console.error('Failed to start exam:', error);
        alert('Failed to start exam. Please try again.');
    }
};
</script>
