function checkTypeSelection(selectElement) {
    if (selectElement.value === 'by-bin') {
        var createCountModal = new bootstrap.Modal(document.getElementById('createCountModal'));
        var byBinModal = new bootstrap.Modal(document.getElementById('byBinModal'));
        createCountModal.hide();
        byBinModal.show();
    }
}

// Handle Occurrence Selection Change
function handleOccurrenceChange(selectElement) {
    const additionalSelectionContainer = document.getElementById('additionalSelectionContainer');
    additionalSelectionContainer.innerHTML = ''; // Clear previous content

    if (selectElement.value === 'monthly') {
        addOptions(additionalSelectionContainer, 'Select Day of Month', [0, 15, 30]);
    } else if (selectElement.value === 'weekly') {
        addOptions(additionalSelectionContainer, 'Select Day of Week', ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday']);
    }
}

// Function to add a dropdown with given options
function addOptions(container, label, options) {
    const labelElement = document.createElement('label');
    labelElement.classList.add('form-label');
    labelElement.innerText = label;
    container.appendChild(labelElement);

    const selectElement = document.createElement('select');
    selectElement.classList.add('form-select');

    options.forEach(option => {
        const optionElement = document.createElement('option');
        optionElement.value = option;
        optionElement.innerText = option;
        selectElement.appendChild(optionElement);
    });

    container.appendChild(selectElement);
}