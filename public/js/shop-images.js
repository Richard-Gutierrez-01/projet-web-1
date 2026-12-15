/** Entry point */
function main() {
  const fieldset = document.querySelector(".image-fields_creme");
  if (fieldset === null) return;

  const firstBlock = fieldset.querySelector(".obligatory_image");
  const optionalBlocks = Array.from(fieldset.querySelectorAll(".not-obligatory_image"));
  if (firstBlock === null) return;

  const addButton = createAddButton();

  setupPreview(firstBlock);

  for (const block of optionalBlocks) {
    setupPreview(block);
    setupOptionalBlock(block, firstBlock, optionalBlocks, addButton);
  }

  if (optionalBlocks.length > 0) {
    addButton.addEventListener("click", () => handleAddImage(optionalBlocks, addButton));
    syncAddButton(firstBlock, optionalBlocks, addButton);
  }
}

main();

/**
 * Creates the button that reveals the next hidden image block.
 * @returns {HTMLButtonElement}
 */
function createAddButton() {
  const button = document.createElement("button");
  button.type = "button";
  button.classList.add("btn-image");
  button.textContent = "Ajouter une autre image";
  return button;
}

/**
 * Creates the preview image element for a block.
 * @returns {HTMLImageElement}
 */
function createPreviewImage() {
  const image = document.createElement("img");
  image.classList.add("preview_image");
  image.hidden = true;
  return image;
}

/**
 * Creates an error message announced by screen readers.
 * @returns {HTMLParagraphElement}
 */
function createErrorMessage() {
  const paragraph = document.createElement("p");
  paragraph.setAttribute("role", "status");
  paragraph.classList.add("form-error", "image-preview-error");
  paragraph.hidden = true;
  return paragraph;
}

/**
 * Attaches live URL preview and load error handling to an image block.
 * @param {HTMLElement} block
 */
function setupPreview(block) {
  const urlInput = block.querySelector(".input_url");
  const captionInput = block.querySelector(".input_caption");
  if (urlInput === null) return;

  const preview = createPreviewImage();
  const errorMessage = createErrorMessage();

  urlInput.after(errorMessage);
  block.append(preview);

  preview.addEventListener("load", () => handleImageLoad(preview, errorMessage));
  preview.addEventListener("error", () => handleImageError(preview, errorMessage));
  urlInput.addEventListener("input", () => handleUrlChange(urlInput, captionInput, preview, errorMessage));

  if (captionInput !== null) {
    captionInput.addEventListener("input", () => updatePreviewAlt(captionInput, preview));
  }

  if (urlInput.value.trim() !== "") {
    handleUrlChange(urlInput, captionInput, preview, errorMessage);
  }
}

/**
 * Updates the preview image when the URL input changes.
 * @param {HTMLInputElement} urlInput
 * @param {HTMLInputElement|null} captionInput
 * @param {HTMLImageElement} preview
 * @param {HTMLParagraphElement} errorMessage
 */
function handleUrlChange(urlInput, captionInput, preview, errorMessage) {
  const rawUrl = urlInput.value.trim();
  updatePreviewAlt(captionInput, preview);

  if (rawUrl === "") {
    hidePreview(preview);
    errorMessage.hidden = true;
    return;
  }

  if (!urlInput.validity.valid) {
    hidePreview(preview);
    errorMessage.textContent = "Entrez une URL valide.";
    errorMessage.hidden = false;
    return;
  }

  errorMessage.hidden = true;
  preview.src = rawUrl;
}

/**
 * Updates the alternative text of the preview image from the caption input.
 * @param {HTMLInputElement|null} captionInput
 * @param {HTMLImageElement} preview
 */
function updatePreviewAlt(captionInput, preview) {
  const caption = captionInput !== null ? captionInput.value.trim() : "";
  preview.alt = caption !== "" ? caption : "Aperçu de l'image";
}

/**
 * Displays the preview image once loaded.
 * @param {HTMLImageElement} preview
 * @param {HTMLParagraphElement} errorMessage
 */
function handleImageLoad(preview, errorMessage) {
  errorMessage.hidden = true;
  preview.hidden = false;
}

/**
 * Displays an error message when the image cannot be loaded.
 * @param {HTMLImageElement} preview
 * @param {HTMLParagraphElement} errorMessage
 */
function handleImageError(preview, errorMessage) {
  hidePreview(preview);
  errorMessage.textContent = "Impossible de charger l'image à partir de cette URL.";
  errorMessage.hidden = false;
}

/**
 * Hides and resets the preview image element.
 * @param {HTMLImageElement} preview
 */
function hidePreview(preview) {
  preview.hidden = true;
  preview.removeAttribute("src");
}

/**
 * Adds a delete button to an optional image block and hides it if empty.
 * @param {HTMLElement} block
 * @param {HTMLElement} firstBlock
 * @param {HTMLElement[]} optionalBlocks
 * @param {HTMLButtonElement} addButton
 */
function setupOptionalBlock(block, firstBlock, optionalBlocks, addButton) {
  const removeButton = document.createElement("button");
  removeButton.type = "button";
  removeButton.classList.add("btn-image_delete");
  removeButton.textContent = "Supprimer";

  removeButton.addEventListener("click", () => {
    clearBlock(block);
    block.hidden = true;
    syncAddButton(firstBlock, optionalBlocks, addButton);
  });

  block.append(removeButton);

  if (!hasContentOrError(block)) {
    block.hidden = true;
  }
}

/**
 * Reveals the first hidden optional image block and focuses its input.
 * @param {HTMLElement[]} optionalBlocks
 * @param {HTMLButtonElement} addButton
 */
function handleAddImage(optionalBlocks, addButton) {
  const nextHidden = optionalBlocks.find((block) => block.hidden);
  if (nextHidden === undefined) return;

  nextHidden.hidden = false;
  nextHidden.querySelector("input")?.focus();
  syncAddButton(nextHidden.parentElement.querySelector(".obligatory_image"), optionalBlocks, addButton);
}

/**
 * Places the add button inside the last visible image block, just above its delete button.
 * @param {HTMLElement} firstBlock
 * @param {HTMLElement[]} optionalBlocks
 * @param {HTMLButtonElement} addButton
 */
function syncAddButton(firstBlock, optionalBlocks, addButton) {
  const visibleOptional = optionalBlocks.filter((block) => !block.hidden);
  addButton.hidden = visibleOptional.length === optionalBlocks.length;

  const targetBlock = visibleOptional.at(-1) ?? firstBlock;
  const removeButton = targetBlock.querySelector(".btn-image_delete");

  if (removeButton !== null) {
    removeButton.before(addButton);
  } else {
    targetBlock.append(addButton);
  }
}

/**
 * Checks whether an optional image block already has a value or a validation error.
 * @param {HTMLElement} block
 * @returns {boolean}
 */
function hasContentOrError(block) {
  const inputs = Array.from(block.querySelectorAll("input"));
  const hasValue = inputs.some((input) => input.value.trim() !== "");
  const hasError = block.querySelector(".form-error:not([hidden])") !== null;
  return hasValue || hasError;
}

/**
 * Clears all inputs, preview, and error messages inside an optional image block.
 * @param {HTMLElement} block
 */
function clearBlock(block) {
  for (const input of block.querySelectorAll("input")) {
    input.value = "";
    input.removeAttribute("aria-invalid");
  }

  const preview = block.querySelector(".preview_image");
  if (preview !== null) {
    hidePreview(preview);
  }

  for (const error of block.querySelectorAll(".form-error")) {
    if (error.classList.contains("image-preview-error")) {
      error.hidden = true;
      error.textContent = "";
    } else {
      error.remove();
    }
  }
}