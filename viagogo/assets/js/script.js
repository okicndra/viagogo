// Custom JavaScript
document.addEventListener('DOMContentLoaded', function() {
    // Auto-hide alerts after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });

    // Ticket selection
    const ticketCards = document.querySelectorAll('.ticket-card');
    ticketCards.forEach(function(card) {
        card.addEventListener('click', function() {
            ticketCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            const ticketId = this.dataset.ticketId;
            document.getElementById('selected_ticket_id').value = ticketId;
        });
    });

    // Quantity input validation
    const quantityInputs = document.querySelectorAll('.quantity-input');
    quantityInputs.forEach(function(input) {
        input.addEventListener('change', function() {
            const max = parseInt(this.getAttribute('max'));
            const value = parseInt(this.value);
            if (value > max) {
                this.value = max;
                alert('Jumlah melebihi stok yang tersedia!');
            }
            if (value < 1) {
                this.value = 1;
            }
        });
    });

    // Confirm delete
    const deleteButtons = document.querySelectorAll('.btn-delete');
    deleteButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            if (!confirm('Apakah Anda yakin ingin menghapus?')) {
                e.preventDefault();
            }
        });
    });
});

