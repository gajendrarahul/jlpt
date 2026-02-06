import apiService from "./api";

export default {
    startExam(level) {
        return apiService.post("/jlpt/start", { level });
    },

    submitAnswer(sessionId, questionId, optionId) {
        return apiService.post("/jlpt/answer", {
            session_id: sessionId,
            question_id: questionId,
            option_id: optionId,
        });
    },

    finishExam(sessionId) {
        return apiService.post("/jlpt/finish", { session_id: sessionId });
    },

    getHistory() {
        return apiService.get("/jlpt/history");
    },

    getUnlockedLevels() {
        return apiService.get("/jlpt/unlocked-levels");
    },
};
