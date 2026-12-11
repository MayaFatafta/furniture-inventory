// Mobile menu toggle. All rules are enforced on the server; this file only improves the layout.
document.addEventListener('click', function (e) {
  if (e.target.closest('.menu')) {
    document.querySelector('.mbar nav').classList.toggle('open');
  }
});
// Show the recorded quantity of the chosen product beside stock forms.
document.addEventListener('change', function (e) {
  if (e.target.matches('select[data-qty-target]')) {
    var opt = e.target.selectedOptions[0];
    var out = document.getElementById(e.target.dataset.qtyTarget);
    if (out) out.value = opt && opt.dataset.qty !== undefined ? opt.dataset.qty : '';
  }
});
