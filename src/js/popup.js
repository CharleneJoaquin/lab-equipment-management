function openPopup(id, button) {
    const popup = document.getElementById(id);
    //sets the title of the popup to what the label of the clicked button is
    popup.querySelector('h3').textContent = button.textContent.trim();
    //copies req id and button action to the popup hidden fields so it can be submitted by the form
    popup.querySelector('[name=request_id]').value = button.form.request_id.value;
    popup.querySelector('[name=action]').value = button.value;
    popup.showModal();
}