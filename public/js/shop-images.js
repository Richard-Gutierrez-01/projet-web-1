/** Entry point */
function main() {
  const fieldset = document.querySelector(".image-fields_creme");
  if (fieldset === null) return;

  const firstBlock = fieldset.querySelector(".obligatory_image");
  const optionalBlocks = Array.from(fieldset.querySelectorAll(".not-obligatory_image"));
  if (firstBlock === null || optionalBlocks.length === 0) return;

  const addButton = createAddButton();

  for (const block of optionalBlocks) {
    setupOptionalBlock(block, firstBlock, optionalBlocks, addButton);
  }

  addButton.addEventListener("click", () => handleAddImage(optionalBlocks, addButton));
  syncAddButton(firstBlock, optionalBlocks, addButton);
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
  button.textContent = "Ajouter une image";
  return button;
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
  const hasError = block.querySelector(".form-error") !== null;
  return hasValue || hasError;
}

/**
 * Clears all inputs and error messages inside an optional image block.
 * @param {HTMLElement} block
 */
function clearBlock(block) {
  for (const input of block.querySelectorAll("input")) {
    input.value = "";
    input.removeAttribute("aria-invalid");
  }
  for (const error of block.querySelectorAll(".form-error")) {
    error.remove();
  }
}