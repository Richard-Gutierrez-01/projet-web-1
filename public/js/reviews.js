class RequestError extends Error {}

/** Entry point */
function main() {
    const reviewLink = document.querySelector(".btn_review");
    if (reviewLink === null) return;

    const reviewsUrl = getReviewsUrl(reviewLink.href);
    const form = createForm();

    form.addEventListener("submit", (event) =>
        handleSubmit(event, form, reviewsUrl)
    );

    reviewLink.addEventListener("click", (event) => {
        event.preventDefault();
        reviewLink.replaceWith(form);

        form.scrollIntoView({ behavior: "smooth", block: "center" });
        form.querySelector("select").focus();
    });
}

main();

/**
 * Sends the review without reloading the page, then shows a success or error message.
 * @param {SubmitEvent} event
 * @param {HTMLFormElement} form
 * @param {URL} reviewsUrl
 * @returns {Promise<void>}
 */
async function handleSubmit(event, form, reviewsUrl) {
    event.preventDefault();

    const oldMessage = form.querySelector("[role='status']");
    if (oldMessage !== null) oldMessage.remove();

    const payload = new URLSearchParams(new FormData(form));

    try {
        await sendReview(reviewsUrl, payload);
        form.replaceWith(createMessage("Avis publié avec succès!"));

        setTimeout(() => {
            window.location.reload();
        }, 800);
    } catch (error) {
        if (error instanceof RequestError) {
            form.append(createMessage("Impossible de publier l'avis."));
            console.error(error);
            return;
        }

        throw error;
    }
}

/**
 * Creates a review form (rating + text) ready to be inserted into the page.
 * @returns {HTMLFormElement}
 */
function createForm() {
    const form = document.createElement("form");
    form.classList.add("form_details-avis");

    const ratingLabel = document.createElement("label");
    ratingLabel.htmlFor = "review-rating";
    ratingLabel.classList.add("label_rating");
    ratingLabel.textContent = "Choisir une note";

    const select = document.createElement("select");
    select.id = "review-rating";
    select.name = "rating";
    select.required = true;
    select.classList.add("select_rating");

    // An empty first option makes "required" ask for a real choice instead of defaulting to 5.
    const optionsData = [
        { value: "", text: "Choisir une note" },
        { value: "5", text: "5 - Excellent" },
        { value: "4", text: "4 - Très bon" },
        { value: "3", text: "3 - Moyen" },
        { value: "2", text: "2 - Mauvais" },
        { value: "1", text: "1 - Très mauvais" }
    ];

    for (const data of optionsData) {
        const option = document.createElement("option");
        option.value = data.value;
        option.textContent = data.text;
        select.append(option);
    }

    const textLabel = document.createElement("label");
    textLabel.htmlFor = "review-text";
    textLabel.classList.add("label_avis");
    textLabel.textContent = "Votre avis";

    const textarea = document.createElement("textarea");
    textarea.id = "review-text";
    textarea.name = "text";
    textarea.rows = 8;
    textarea.maxLength = 2000;
    textarea.placeholder = "Votre avis...";
    textarea.required = true;
    textarea.classList.add("textarea_avis");

    const button = document.createElement("button");
    button.type = "submit";
    button.textContent = "Publier l'avis";
    button.classList.add("btn_avis");

    form.append(ratingLabel, select, textLabel, textarea, button);

    return form;
}

/**
 * Returns the PHP endpoint where the review is sent.
 * The existing /reviews/create URL and its shop_id query parameter are preserved.
 * @param {string} link
 * @returns {URL}
 */
function getReviewsUrl(link) {
    return new URL(link);
}

/**
 * Sends the review data to the server.
 * @param {URL} url
 * @param {URLSearchParams} payload
 * @returns {Promise<void>}
 * @throws {RequestError}
 */
async function sendReview(url, payload) {
    let response;

    try {
        response = await fetch(url, {
            method: "POST",
            body: payload
        });
    } catch {
        throw new RequestError("Impossible de communiquer avec le serveur.");
    }

    if (!response.ok) {
        throw new RequestError(`Erreur HTTP: ${response.status}`);
    }
}

/**
 * Creates a paragraph announced by screen readers.
 * @param {string} text
 * @returns {HTMLParagraphElement}
 */
function createMessage(text) {
    const paragraph = document.createElement("p");
    paragraph.setAttribute("role", "status");
    paragraph.textContent = text;

    return paragraph;
}