// Mobile menu toggle. All rules are enforced on the server; this file only improves the layout.
document.addEventListener('click', function (event) {
  if (event.target.closest('.menu')) {
    document.querySelector('.mbar nav').classList.toggle('open');
  }
});
// Show the recorded quantity of the chosen product beside stock forms.
document.addEventListener('change', function (event) {
  if (event.target.matches('select[data-qty-target]')) {
    var selectedOption = event.target.selectedOptions[0];
    var quantityField = document.getElementById(event.target.dataset.qtyTarget);
    if (!quantityField) {
      return;
    }

    if (selectedOption && selectedOption.dataset.qty !== undefined) {
      quantityField.value = selectedOption.dataset.qty;
    } else {
      quantityField.value = '';
    }
  }
});
