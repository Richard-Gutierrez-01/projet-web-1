class RequestError extends Error {}
class ValidationError extends Error {}

/** Entry point */
function main() {
    const passwordEl = document.querySelector("#password[data-check-url]");
    if (passwordEl === null) return;

    const feedbackEl = getFeedbackElement(passwordEl);

    passwordEl.addEventListener("input", async () => {
        const password = passwordEl.value;

        if (password === "") {
            renderFeedback(feedbackEl, "", false);
            return;
        }

        try {
            await checkPassword(passwordEl.dataset.checkUrl, password);
            renderFeedback(feedbackEl, "Mot de passe valide", true);
        } catch (error) {
            switch (true) {
                case error instanceof ValidationError:
                    renderFeedback(feedbackEl, error.message, false);
                    break;
                case error instanceof RequestError:
                    renderFeedback(feedbackEl, "Vérification indisponible. Vous pouvez quand même soumettre le formulaire.", false);
                    console.error(error);
                    break;
                default:
                    throw error;
            }
        }
    });
}

main();

/**
 * Returns the paragraph under the field that holds its messages.
 * Uses the same id as FormValidator.js, so only one message is shown.
 * @param {HTMLInputElement} passwordEl
 * @returns {HTMLParagraphElement}
 */
function getFeedbackElement(passwordEl) {
    const errorId = `${passwordEl.id}-error`;
    const existing = document.getElementById(errorId);
    if (existing !== null) return existing;

    const p = document.createElement("p");
    p.id = errorId;
    p.className = "form-error";
    const anchor = passwordEl.closest("password-toggle") ?? passwordEl;
    anchor.after(p);
    return p;
}

/**
 * Shows a message under the password field.
 * @param {HTMLParagraphElement} feedbackEl
 * @param {string} message
 * @param {boolean} isValid true for the positive message
 */
function renderFeedback(feedbackEl, message, isValid) {
    feedbackEl.textContent = message;
    feedbackEl.classList.toggle("form-success", isValid);
}

/**
 * Sends the password to the server to check it against the server's rules.
 * @param {string} url
 * @param {string} password
 * @returns {Promise<void>}
 * @throws {RequestError}
 * @throws {ValidationError}
 */
async function checkPassword(url, password) {
    let response;
    try {
        response = await fetch(url, {
            method: "POST",
            headers: {
                "Content-Type": "application/json",
                Accept: "application/json",
            },
            body: JSON.stringify({ password }),
        });
    } catch {
        throw new RequestError("Impossible de communiquer avec le serveur.");
    }

    // 422 : le mot de passe ne respecte pas les règles
    if (response.status === 422) {
        let data;
        try {
            data = await response.json();
        } catch {
            throw new RequestError("Le serveur n'a pas retourné un JSON valide.");
        }

        if (data && data.field_errors && data.field_errors.password) {
            throw new ValidationError(data.field_errors.password);
        }

        throw new RequestError("Le serveur n'a pas retourné de message d'erreur.");
    }

    if (!response.ok) {
        throw new RequestError(`Erreur HTTP : ${response.status}`);
    }
}