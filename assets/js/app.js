// Simple client-side behaviour. All rules are checked again on the server.
document.addEventListener('DOMContentLoaded', function () {
    // Ask for confirmation before any delete form is submitted.
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.dataset.confirm)) {
                event.preventDefault();
            }
        });
    });

    // On the Payments page, fill in the plan fee when a member is selected.
    var memberSelect = document.getElementById('payment-member');
    var amountInput = document.getElementById('payment-amount');
    if (memberSelect && amountInput) {
        memberSelect.addEventListener('change', function () {
            var option = memberSelect.options[memberSelect.selectedIndex];
            if (option && option.dataset.fee) {
                amountInput.value = option.dataset.fee;
            }
        });
    }
});
