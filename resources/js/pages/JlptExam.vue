<template>
    <div class="max-w-4xl mx-auto p-5">
        <div class="flex justify-between items-center mb-8 pb-4 border-b-2 border-indigo-500">
            <div class="flex items-center gap-4">
                <h1 class="text-3xl font-bold">{{ level }} Exam</h1>
                <button
                    @click="cancelExam"
                    class="px-4 py-1.5 text-sm font-semibold text-rose-500 hover:bg-rose-50 rounded-md transition-colors border border-rose-200 hover:border-rose-300"
                >
                    Cancel Test
                </button>
            </div>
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
                    <audio v-if="!isImage(question.media_url)" controls class="w-full">
                        <source :src="question.media_url" type="audio/mpeg">
                        Your browser does not support the audio element.
                    </audio>
                    <div v-else class="flex justify-center">
                        <img :src="question.media_url" class="max-w-full h-auto rounded-lg shadow-sm border border-gray-200" alt="Question Image" />
                    </div>
                </div>

                <!-- Standard Question Options -->
                <div v-if="question.type !== 'star_question'" class="flex flex-col gap-3">
                    <label
                        v-for="option in question.options"
                        :key="option.id"
                        class="flex items-center p-3 rounded-md transition-all duration-300 border-2"
                        :class="[
                            evaluations[question.id] === undefined
                                ? 'bg-gray-50 cursor-pointer hover:bg-gray-100 border-transparent hover:border-indigo-200'
                                : (answers[question.id] === option.id
                                    ? (evaluations[question.id] ? 'bg-green-50 border-green-500' : 'bg-red-50 border-red-500')
                                    : 'bg-gray-50 opacity-60 border-transparent cursor-not-allowed')
                        ]"
                    >
                        <input
                            type="radio"
                            :name="'question-' + question.id"
                            :value="option.id"
                            v-model="answers[question.id]"
                            @change="submitAnswer(question.id, option.id)"
                            :disabled="evaluations[question.id] !== undefined"
                            class="mr-3 h-4 w-4 text-indigo-600 border-gray-300 focus:ring-indigo-500"
                        />
                        <span class="text-gray-700 font-medium" :class="evaluations[question.id] !== undefined && answers[question.id] === option.id ? (evaluations[question.id] ? 'text-green-700' : 'text-red-700') : ''">
                            {{ option.content }}
                        </span>
                    </label>
                </div>

                <!-- Star Question Interactive UI -->
                <div v-else class="mt-6 text-center">
                    <div class="flex flex-wrap items-center justify-center gap-4 mb-8 py-6 bg-indigo-50/50 rounded-xl border border-indigo-100 transition-all duration-300"
                        :class="[
                            evaluations[question.id] === undefined
                                ? ''
                                : (evaluations[question.id] ? 'bg-green-50 border-green-200 ring-2 ring-green-500 ring-offset-2' : 'bg-red-50 border-red-200 ring-2 ring-red-500 ring-offset-2')
                        ]"
                    >
                        <div
                            v-for="(slot, sIdx) in [0, 1, 2, 3]"
                            :key="sIdx"
                            @click="evaluations[question.id] === undefined && handleStarSegmentClick(question.id, null, sIdx)"
                            class="relative min-w-[120px] h-14 px-4 flex items-center justify-center border-2 border-dashed rounded-lg transition-all duration-200"
                            :class="[
                                evaluations[question.id] === undefined ? 'cursor-pointer' : 'cursor-default',
                                starAnswers[question.id]?.[sIdx]
                                    ? 'bg-white border-indigo-400 shadow-sm'
                                    : 'bg-indigo-100/30 border-indigo-200 hover:border-indigo-300',
                                sIdx === 2 ? (evaluations[question.id] === undefined ? 'ring-2 ring-amber-400 ring-offset-2' : '') : ''
                            ]"
                        >
                            <span v-if="starAnswers[question.id]?.[sIdx]" class="text-lg font-bold text-indigo-700">
                                {{ starAnswers[question.id][sIdx] }}
                            </span>
                            <span v-else-if="sIdx === 2" class="text-2xl text-amber-500 font-black">★</span>
                            <span v-else class="text-indigo-200 text-sm">Slot {{ sIdx + 1 }}</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap justify-center gap-3">
                        <button
                            v-for="segment in question.metadata?.segments"
                            :key="segment"
                            @click="evaluations[question.id] === undefined && handleStarSegmentClick(question.id, segment)"
                            :disabled="isSegmentPlaced(question.id, segment) || evaluations[question.id] !== undefined"
                            class="px-6 py-3 bg-white border-2 border-gray-200 rounded-full font-bold text-gray-700 transition-all duration-200 shadow-sm"
                            :class="[
                                isSegmentPlaced(question.id, segment) || evaluations[question.id] !== undefined
                                    ? 'opacity-30 cursor-not-allowed border-gray-100 bg-gray-50'
                                    : 'hover:border-indigo-500 hover:text-indigo-600 hover:-translate-y-1 hover:shadow-md'
                            ]"
                        >
                            {{ segment }}
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div v-else class="text-center py-10 text-gray-500 italic">
            <p>No questions available for this section.</p>
        </div>

        <div class="text-center py-5">
            <button
                v-if="!isLastSection"
                @click="goToNextSection"
                class="px-10 py-4 text-lg font-bold text-white rounded-lg cursor-pointer transition-all duration-200 shadow-md hover:-translate-y-0.5 active:scale-95 bg-gradient-to-r from-indigo-500 to-purple-600 hover:from-indigo-600 hover:to-purple-700"
            >
                Next Section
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
const evaluations = ref({}); // { questionId: boolean }
const starAnswers = ref({}); // { questionId: [null, null, null, null] }
const completedSections = ref(new Set());
const timeRemaining = ref(0);
const timerInterval = ref(null);

const getLevelDuration = (lvl) => {
    const durations = {
        'N1': 170 * 60,
        'N2': 155 * 60,
        'N3': 140 * 60,
        'N4': 115 * 60,
        'N5': 90 * 60
    };
    return durations[lvl] || 60 * 60;
};

// Star Question logic
const handleStarSegmentClick = (questionId, segmentText, slotIndex = null) => {
    if (!starAnswers.value[questionId]) {
        starAnswers.value[questionId] = [null, null, null, null];
    }

    const currentArrangement = starAnswers.value[questionId];

    // If slotIndex is provided, it means we are removing a segment from a slot
    if (slotIndex !== null) {
        currentArrangement[slotIndex] = null;
    } else {
        // Find first empty slot
        const emptySlot = currentArrangement.indexOf(null);
        if (emptySlot !== -1) {
            // Check if segment is already placed
            if (currentArrangement.includes(segmentText)) return;
            currentArrangement[emptySlot] = segmentText;
        }
    }

    // Check if ALL slots are filled before validating
    const allFilled = currentArrangement.every(slot => slot !== null);

    if (allFilled) {
        const starSegment = currentArrangement[2]; // Index 2 is the ★ position
        if (starSegment) {
            // Find the option ID for this segment
            const question = questions.value[currentSection.value].find(q => q.id === questionId);
            const option = question.options.find(o => o.content === starSegment);
            if (option) {
                answers.value[questionId] = option.id;
                submitAnswer(questionId, option.id);
            }
        }
    }
};

const isSegmentPlaced = (questionId, segmentText) => {
    return (starAnswers.value[questionId] || []).includes(segmentText);
};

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
    return true; // Random access allowed
};

const switchSection = (section) => {
    if (!canNavigateToSection(section)) {
        return;
    }

    if (isSectionComplete.value) {
        completedSections.value.add(currentSection.value);
    }

    currentSection.value = section;
    window.scrollTo({ top: 0, behavior: 'smooth' });
};

const goToNextSection = () => {
    const currentIndex = sections.indexOf(currentSection.value);
    if (currentIndex < sections.length - 1) {
        if (isSectionComplete.value) {
            completedSections.value.add(currentSection.value);
        }
        currentSection.value = sections[currentIndex + 1];
        window.scrollTo({ top: 0, behavior: 'smooth' });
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

const isImage = (url) => {
    if (!url) return false;
    const extensions = ['.png', '.jpg', '.jpeg', '.gif', '.webp', '.svg'];
    return extensions.some(ext => url.toLowerCase().endsWith(ext));
};

const submitAnswer = async (questionId, optionId) => {
    try {
        const response = await jlptService.submitAnswer(sessionId.value, questionId, optionId);
        evaluations.value[questionId] = response.is_correct;
        return response.is_correct;
    } catch (error) {
        console.error('Failed to submit answer:', error);
    }
};

const cancelExam = () => {
    if (window.confirm('Are you sure you want to cancel the test? Your progress will be lost.')) {
        sessionStorage.removeItem('jlpt_exam_data');
        router.push({ name: 'JlptDashboard' });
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
                level: level.value,
                breakdown: JSON.stringify(response.breakdown)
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

    // Set level-specific duration
    timeRemaining.value = getLevelDuration(level.value);

    startTimer();
});

onBeforeUnmount(() => {
    if (timerInterval.value) {
        clearInterval(timerInterval.value);
    }
});
</script>
