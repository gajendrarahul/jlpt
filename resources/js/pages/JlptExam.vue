<template>
    <div class="max-w-4xl mx-auto p-5">
        <div class="flex justify-between items-center mb-8 pb-4 border-b-2 border-indigo-500">
            <h1 class="text-3xl font-bold">{{ level }} Exam</h1>
            <div class="text-2xl font-bold text-indigo-600">Time: {{ formatTime(timeRemaining) }}</div>
        </div>

        <div class="flex gap-2.5 mb-8">
            <button
                v-for="section in sections"
                :key="section"
                @click="switchSection(section)"
                :class="[
                    'px-5 py-2.5 border-2 rounded-md cursor-pointer transition-all duration-300 relative font-medium',
                    currentSection === section ? 'bg-indigo-500 text-white border-indigo-500' : 'bg-gray-100 border-transparent text-gray-700 hover:border-indigo-500',
                    !canNavigateToSection(section) ? 'opacity-50 cursor-not-allowed' : ''
                ]"
                :disabled="!canNavigateToSection(section)"
            >
                {{ capitalize(section) }}
                <span v-if="completedSections.has(section)" :class="['ml-2 font-bold', currentSection === section ? 'text-white' : 'text-green-500']">✓</span>
            </button>
        </div>

        <div class="mb-8" v-if="currentQuestions.length > 0">
            <div class="bg-white p-6 mb-6 rounded-lg shadow-md border border-gray-100" v-for="(question, index) in currentQuestions" :key="question.id">
                <h3 class="text-xl font-bold text-gray-800">Question {{ index + 1 }}</h3>
                <p class="text-lg my-4 leading-relaxed text-gray-700">{{ question.content }}</p>

                <div v-if="question.media_url" class="my-4 p-3 bg-slate-50 rounded-lg border border-slate-100">
                    <audio controls class="w-full">
                        <source :src="question.media_url" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                </div>

                <div class="flex flex-col gap-3">
                    <label
                        v-for="option in question.options"
                        :key="option.id"
                        class="flex items-center p-3 bg-gray-50 rounded-md cursor-pointer transition-colors duration-200 hover:bg-gray-100 border border-transparent hover:border-indigo-200"
                    >
                        <input
                            type="radio"
                            :name="'question-' + question.id"
                            :value="option.id"
                            v-model="answers[question.id]"
                            @change="submitAnswer(question.id, option.id)"
                            class="mr-3 h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500"
                        />
                        <span class="text-gray-700">{{ option.content }}</span>
                    </label>
                </div>
            </div>
        </div>

        <div v-else class="text-center py-10 text-gray-500 italic">
            <p>No questions available for this section.</p>
        </div>

        <div class="text-center py-5">
            <button
                v-if="!isLastSection || !isSectionComplete"
                @click="goToNextSection"
                :disabled="!isSectionComplete"
                class="px-10 py-4 text-lg font-bold text-white rounded-lg cursor-pointer transition-all duration-200 shadow-md hover:-translate-y-0.5 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none disabled:shadow-none bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700"
            >
                {{ isSectionComplete ? 'Next Section' : 'Complete Current Section First' }}
            </button>
            <button
                v-else
                @click="finishExam"
                class="px-10 py-4 text-lg font-bold text-white rounded-lg cursor-pointer transition-all duration-200 shadow-md hover:-translate-y-0.5 active:scale-95 bg-gradient-to-r from-pink-500 to-rose-500 hover:from-pink-600 hover:to-rose-600"
            >
                Finish Exam
            </button>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useRouter } from 'vue-router';
import jlptService from '../services/jlptService';

const router = useRouter();

// Load exam data from sessionStorage
const examData = JSON.parse(sessionStorage.getItem('jlpt_exam_data') || '{}');

const sessionId = ref(examData.sessionId);
const questions = ref(examData.questions || {});
const level = ref(examData.level);
const currentSection = ref('vocabulary');
const sections = ['vocabulary', 'grammar', 'reading', 'listening'];
const answers = ref({});
const completedSections = ref(new Set());
const timeRemaining = ref(3600);
const timerInterval = ref(null);

const currentQuestions = computed(() => {
    return questions.value[currentSection.value] || [];
});

const isSectionComplete = computed(() => {
    const sectionQuestions = currentQuestions.value;
    if (sectionQuestions.length === 0) return true;

    return sectionQuestions.every(q => answers.value[q.id] !== undefined);
});

const isLastSection = computed(() => {
    return currentSection.value === sections[sections.length - 1];
});

const canNavigateToSection = (targetSection) => {
    const targetIndex = sections.indexOf(targetSection);
    const currentIndex = sections.indexOf(currentSection.value);

    // Can always go back to previous sections
    if (targetIndex <= currentIndex) return true;

    // Can go to next section only if current is complete
    if (targetIndex === currentIndex + 1) {
        return isSectionComplete.value;
    }

    // Can't skip sections
    return false;
};

const switchSection = (section) => {
    if (!canNavigateToSection(section)) {
        return;
    }

    if (isSectionComplete.value) {
        completedSections.value.add(currentSection.value);
    }

    currentSection.value = section;
};

const goToNextSection = () => {
    if (!isSectionComplete.value) {
        alert('Please complete all questions in the current section before proceeding.');
        return;
    }

    const currentIndex = sections.indexOf(currentSection.value);
    if (currentIndex < sections.length - 1) {
        completedSections.value.add(currentSection.value);
        currentSection.value = sections[currentIndex + 1];
    }
};

const startTimer = () => {
    timerInterval.value = setInterval(() => {
        if (timeRemaining.value > 0) {
            timeRemaining.value--;
        } else {
            finishExam();
        }
    }, 1000);
};

const formatTime = (seconds) => {
    const mins = Math.floor(seconds / 60);
    const secs = seconds % 60;
    return `${mins}:${secs.toString().padStart(2, '0')}`;
};

const capitalize = (str) => {
    return str.charAt(0).toUpperCase() + str.slice(1);
};

const submitAnswer = async (questionId, optionId) => {
    try {
        await jlptService.submitAnswer(sessionId.value, questionId, optionId);
    } catch (error) {
        console.error('Failed to submit answer:', error);
    }
};

const finishExam = async () => {
    try {
        const response = await jlptService.finishExam(sessionId.value);
        console.log('Finish exam raw response:', response);

        // Clear exam data from sessionStorage
        sessionStorage.removeItem('jlpt_exam_data');

        router.push({
            name: 'JlptResult',
            params: {
                score: response.score,
                level: level.value
            }
        });
    } catch (error) {
        console.error('Failed to finish exam:', error);
        alert('Failed to finish exam. Please try again.');
    }
};

onMounted(() => {
    // Redirect to dashboard if no exam data
    if (!examData.sessionId) {
        router.push({ name: 'JlptDashboard' });
        return;
    }
    startTimer();
});

onBeforeUnmount(() => {
    if (timerInterval.value) {
        clearInterval(timerInterval.value);
    }
});
</script>
