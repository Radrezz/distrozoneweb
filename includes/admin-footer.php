<?php
// includes/admin-footer.php
?>
</div> <!-- End container-fluid -->
</main>

<!-- JavaScript -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // Mobile sidebar toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const adminSidebar = document.getElementById('adminSidebar');
    const adminMain = document.getElementById('adminMain');

    if (sidebarToggle) {
        sidebarToggle.addEventListener('click', () => {
            adminSidebar.classList.toggle('show');
        });
    }

    // Close sidebar when clicking outside on mobile
    document.addEventListener('click', (e) => {
        if (window.innerWidth <= 992) {
            if (!adminSidebar.contains(e.target) &&
                !sidebarToggle.contains(e.target) &&
                adminSidebar.classList.contains('show')) {
                adminSidebar.classList.remove('show');
            }
        }
    });

    // Auto-hide alerts
    document.addEventListener('DOMContentLoaded', () => {
        const alerts = document.querySelectorAll('.alert');
        alerts.forEach(alert => {
            setTimeout(() => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        });

        // Initialize scroll animations
        initScrollAnimations();
    });

    // Scroll animation function
    function initScrollAnimations() {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animated');

                    // Stagger animation for grid items
                    if (entry.target.classList.contains('stats-grid')) {
                        const cards = entry.target.querySelectorAll('.stat-card');
                        cards.forEach((card, index) => {
                            setTimeout(() => {
                                card.classList.add('animated');
                            }, index * 100);
                        });
                    }
                }
            });
        }, {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        });

        // Observe all animated elements
        document.querySelectorAll('.animate-on-scroll, .animate-fade-left, .animate-fade-right, .animate-scale, .animate-rotate').forEach(el => {
            observer.observe(el);
        });
    }

    // Modal function
    function showModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }
    }

    function hideModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.classList.remove('show');
            document.body.style.overflow = '';
        }
    }

    // Close modal when clicking outside
    document.addEventListener('click', (e) => {
        if (e.target.classList.contains('modal')) {
            e.target.classList.remove('show');
            document.body.style.overflow = '';
        }
    });

    // Confirm delete function
    function confirmDelete(url, itemName) {
        if (confirm(`Apakah Anda yakin ingin menghapus "${itemName}"?`)) {
            window.location.href = url;
        }
    }

    // Export to Excel function
    function exportToExcel(tableId, filename) {
        const table = document.getElementById(tableId);
        const html = table.outerHTML;
        const blob = new Blob([html], { type: 'application/vnd.ms-excel' });
        const url = URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename || 'export_' + new Date().toISOString().split('T')[0] + '.xls';
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        URL.revokeObjectURL(url);
    }

    // Print function
    function printElement(elementId) {
        const printContent = document.getElementById(elementId).outerHTML;
        const printWindow = window.open('', '_blank');
        printWindow.document.write(`
                <html>
                <head>
                    <title>Print - DistroZone</title>
                    <style>
                        body { font-family: Arial, sans-serif; margin: 20px; }
                        table { width: 100%; border-collapse: collapse; }
                        th, td { border: 1px solid #ddd; padding: 8px; }
                        th { background: #f5f5f5; }
                        @media print {
                            .no-print { display: none; }
                        }
                    </style>
                </head>
                <body>
                    ${printContent}
                </body>
                </html>
            `);
        printWindow.document.close();
        printWindow.print();
    }
</script>
</body>

</html>