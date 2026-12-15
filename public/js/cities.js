class RequestError extends Error {}

/** Entry point */
function main() {
  const provinceSelect = document.querySelector("#province");
  const citySelect = document.querySelector("#city");
  if (provinceSelect === null || citySelect === null) return;

  const baseUrl = provinceSelect.form?.dataset.baseUrl ?? "";
  const initialNodes = Array.from(citySelect.children).map((node) => node.cloneNode(true));

  provinceSelect.addEventListener("change", () =>
    handleProvinceChange(provinceSelect, citySelect, initialNodes, baseUrl)
  );

  if (provinceSelect.value !== "") {
    handleProvinceChange(provinceSelect, citySelect, initialNodes, baseUrl);
  }
}

main();

/**
 * Shows only the cities of the selected province. The city already selected
 * is kept when it belongs to the province (ex: on the edit page).
 * @param {HTMLSelectElement} provinceSelect
 * @param {HTMLSelectElement} citySelect
 * @param {Element[]} initialNodes
 * @param {string} baseUrl
 * @returns {Promise<void>}
 */
async function handleProvinceChange(provinceSelect, citySelect, initialNodes, baseUrl) {
  const oldMessage = citySelect.parentElement.querySelector(".cities-message");
  if (oldMessage !== null) oldMessage.remove();

  const currentCityId = citySelect.value;
  const provinceId = provinceSelect.value;

  if (provinceId === "") {
    restoreAllCities(citySelect, initialNodes, currentCityId);
    return;
  }

  try {
    const cityIds = await getCityIds(provinceId, baseUrl);
    const placeholder = initialNodes[0].cloneNode(true);
    const matchingOptions = [];

    for (const node of initialNodes) {
      const options = node.tagName === "OPTGROUP" ? Array.from(node.children) : [node];
      for (const option of options) {
        if (option.value !== "" && cityIds.includes(option.value)) {
          const clone = option.cloneNode(true);
          clone.selected = clone.value === currentCityId;
          matchingOptions.push(clone);
        }
      }
    }

    placeholder.selected = !matchingOptions.some((opt) => opt.selected);
    citySelect.replaceChildren(placeholder, ...matchingOptions);
  } catch (error) {
    switch (true) {
      case error instanceof RequestError:
        citySelect.after(
          createMessage("Impossible de mettre à jour la liste des villes. Veuillez réessayer.")
        );
        console.error(error);
        break;
      default:
        throw error;
    }
  }
}

/**
 * Restores all optgroups and options when no province is selected.
 * @param {HTMLSelectElement} citySelect
 * @param {Element[]} initialNodes
 * @param {string} selectedCityId
 */
function restoreAllCities(citySelect, initialNodes, selectedCityId) {
  const clones = initialNodes.map((node) => node.cloneNode(true));
  citySelect.replaceChildren(...clones);
  if (selectedCityId !== "") {
    citySelect.value = selectedCityId;
  }
}

/**
 * Fetches the IDs of the cities of a province.
 * @param {string} provinceId
 * @param {string} baseUrl
 * @returns {Promise<string[]>}
 * @throws {RequestError}
 */
async function getCityIds(provinceId, baseUrl) {
  const url = new URL(`${baseUrl}/api/cities`, location.origin);

  let response;
  try {
    response = await fetch(url, {
      method: "POST",
      headers: {
        "Content-Type": "application/json",
        Accept: "application/json",
      },
      body: JSON.stringify({ province_id: provinceId }),
    });
  } catch {
    throw new RequestError("Impossible de communiquer avec le serveur.");
  }

  if (!response.ok) {
    throw new RequestError(`Erreur HTTP: ${response.status}`);
  }

  let data;
  try {
    data = await response.json();
  } catch {
    throw new RequestError("Le serveur n'a pas retourné un JSON valide.");
  }

  if (typeof data !== "object" || data === null || !Array.isArray(data.city_ids)) {
    throw new RequestError("Le serveur n'a pas retourné une liste de villes.");
  }

  return data.city_ids.map(String);
}

/**
 * Creates an error message announced by screen readers.
 * @param {string} text
 * @returns {HTMLParagraphElement}
 */
function createMessage(text) {
  const paragraph = document.createElement("p");
  paragraph.setAttribute("role", "status");
  paragraph.classList.add("cities-message");
  paragraph.textContent = text;
  return paragraph;
}