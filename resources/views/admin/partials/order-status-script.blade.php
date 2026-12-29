<script>
// Dispatched, Delivered and Cancelled email the customer, so ask first.
function adminChangeOrderStatus(select) {
    const value = select.value;
    const label = select.options[select.selectedIndex].text;
    const emails = ['dispatched', 'delivered', 'cancelled'];
    if (emails.includes(value)) {
        if (!confirm('Mark this order as ' + label + ' and email the customer?')) {
            select.value = select.dataset.current;
            return;
        }
        if (value === 'dispatched' || value === 'cancelled') {
            const note = prompt(value === 'dispatched'
                ? 'Optional: delivery details to include in the email (for example courier name, tracking number or expected day). Leave blank to skip.'
                : 'Optional: reason for cancelling, to include in the email. Leave blank to skip.', '');
            if (note === null) {
                select.value = select.dataset.current;
                return;
            }
            select.form.querySelector('[name=note]').value = note;
        }
    }
    select.form.submit();
}
</script>
