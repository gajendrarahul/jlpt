// Custom Errors
export class ValidationError extends Error {
    constructor(validationErrors, ...params) {
        super(...params);
        this.name = "ValidationError";
        this.validationErrors = validationErrors; // Object with field-specific errors
        this.message = this.formatValidationMessage();
    }

    formatValidationMessage() {
        if (typeof this.validationErrors === "object") {
            return Object.values(this.validationErrors).flat().join(" ");
        }
        return this.message || "Validation failed";
    }
}

export class AuthenticationError extends Error {
    constructor(message = "Authentication failed", ...params) {
        super(message, ...params);
        this.name = "AuthenticationError";
        this.statusCode = 401;
    }
}

export class ServerError extends Error {
    constructor(message = "Server error", statusCode = 500, ...params) {
        super(message, ...params);
        this.name = "ServerError";
        this.statusCode = statusCode;
    }
}

export class NetworkError extends Error {
    constructor(message = "Network error", ...params) {
        super(message, ...params);
        this.name = "NetworkError";
    }
}

export class APIError extends Error {
    constructor(message = "API error", statusCode = null, ...params) {
        super(message, ...params);
        this.name = "APIError";
        this.statusCode = statusCode;
    }
}

// Helper Functions
function isValidationErrorResponse(data) {
    return (
        data &&
        typeof data === "object" &&
        data.errors &&
        typeof data.errors === "object"
    );
}

function isLaravelSuccessResponse(data) {
    return data && typeof data === "object";
}

class ApiService {
    constructor(baseUrl = "") {
        this.baseUrl = baseUrl;
        this.app = null;
    }

    setApp(app) {
        this.app = app;
    }

    _getToken() {
        return localStorage.getItem("token");
    }

    async request(url, options = {}) {
        const headers = {
            Accept: "application/json",
            "Content-Type": "application/json",
            ...options.headers,
        };

        const token = this._getToken();
        if (token) {
            headers["Authorization"] = `Bearer ${token}`;
        }

        const config = {
            ...options,
            headers,
        };

        try {
            const response = await fetch(`${this.baseUrl}${url}`, config);

            let responseData;
            const contentType = response.headers.get("content-type");
            if (contentType && contentType.indexOf("application/json") !== -1) {
                try {
                    responseData = await response.json();
                } catch (jsonError) {
                    throw new APIError(
                        `Invalid response format: ${response.statusText}`,
                        response.status,
                    );
                }
            } else {
                responseData = null; // Handle non-JSON responses if needed
            }

            if (!response.ok) {
                this._handleError(response, responseData);
            } else if (responseData && responseData.toast && this.app) {
                this.app.config.globalProperties.$toast.add(responseData.toast);
            }

            return responseData;
        } catch (error) {
            this._handleNetworkOrCustomError(error);
        }
    }

    _handleError(response, responseData) {
        if (
            response.status === 422 &&
            isValidationErrorResponse(responseData)
        ) {
            throw new ValidationError(
                responseData.errors,
                responseData.message,
            );
        } else if (response.status === 401) {
            throw new AuthenticationError(
                responseData?.message || responseData?.error || "Unauthorized",
            );
        } else if (response.status >= 500) {
            throw new ServerError(
                responseData?.message ||
                    responseData?.error ||
                    "Internal server error",
                response.status,
            );
        } else {
            throw new APIError(
                responseData?.message ||
                    responseData?.error ||
                    response.statusText,
                response.status,
            );
        }
    }

    _handleNetworkOrCustomError(error) {
        if (error instanceof TypeError && error.message.includes("fetch")) {
            throw new NetworkError(
                "Network error. Please check your connection and try again.",
            );
        }

        if (
            error instanceof ValidationError ||
            error instanceof AuthenticationError ||
            error instanceof ServerError ||
            error instanceof NetworkError ||
            error instanceof APIError
        ) {
            throw error;
        }

        throw new APIError(error.message || "Unexpected error occurred");
    }

    get(url, options = {}) {
        return this.request(url, { ...options, method: "GET" });
    }

    post(url, data, options = {}) {
        return this.request(url, {
            ...options,
            method: "POST",
            body: JSON.stringify(data),
        });
    }

    put(url, data, options = {}) {
        return this.request(url, {
            ...options,
            method: "PUT",
            body: JSON.stringify(data),
        });
    }

    delete(url, options = {}) {
        return this.request(url, { ...options, method: "DELETE" });
    }
}

export default new ApiService("/api");
