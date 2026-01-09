// Intersection Observer for Admin Scroll Animations
document.addEventListener("DOMContentLoaded", function () {
  // Setup Intersection Observer
  const observerOptions = {
    root: null,
    rootMargin: "0px",
    threshold: 0.1,
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("animated");

        // Add delay for staggered animations
        const delay = entry.target.getAttribute("data-delay") || 0;
        setTimeout(() => {
          entry.target.style.animationDelay = delay + "ms";
        }, delay);
      }
    });
  }, observerOptions);

  // Observe all elements with animation classes
  const animatedElements = document.querySelectorAll(".animate-on-scroll");
  animatedElements.forEach((el, index) => {
    el.setAttribute("data-delay", index * 100);
    observer.observe(el);
  });

  // Sidebar toggle functionality
  const sidebarToggle = document.querySelector(".sidebar-toggle");
  const sidebar = document.querySelector(".admin-sidebar");

  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener("click", function () {
      sidebar.classList.toggle("show");
      this.innerHTML = sidebar.classList.contains("show") ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });
  }

  // Navbar hide/show on scroll (for admin header)
  let lastScroll = 0;
  const adminHeader = document.querySelector(".admin-header");

  if (adminHeader) {
    window.addEventListener("scroll", () => {
      const currentScroll = window.pageYOffset;

      if (currentScroll <= 100) {
        adminHeader.classList.remove("hidden");
        return;
      }

      if (currentScroll > lastScroll && currentScroll > 100) {
        // Scrolling down
        adminHeader.classList.add("hidden");
      } else {
        // Scrolling up
        adminHeader.classList.remove("hidden");
      }

      lastScroll = currentScroll;
    });
  }

  // Add hover effects to table rows
  const tableRows = document.querySelectorAll(".admin-table tbody tr");
  tableRows.forEach((row) => {
    row.addEventListener("mouseenter", function () {
      this.style.transform = "scale(1.01)";
      this.style.transition = "transform 0.3s ease";
    });

    row.addEventListener("mouseleave", function () {
      this.style.transform = "scale(1)";
    });
  });

  // Notification bell animation
  const notificationBell = document.querySelector(".notification-bell");
  if (notificationBell) {
    notificationBell.addEventListener("click", function () {
      this.style.animation = "bounce 0.5s ease";
      setTimeout(() => {
        this.style.animation = "";
      }, 500);
    });
  }

  // Form input focus effects
  const formInputs = document.querySelectorAll(".form-control, .form-select");
  formInputs.forEach((input) => {
    input.addEventListener("focus", function () {
      this.parentElement.classList.add("focused");
    });

    input.addEventListener("blur", function () {
      this.parentElement.classList.remove("focused");
    });
  });

  // Button click ripple effect
  const buttons = document.querySelectorAll(".btn");
  buttons.forEach((button) => {
    button.addEventListener("click", function (e) {
      const x = e.clientX - e.target.getBoundingClientRect().left;
      const y = e.clientY - e.target.getBoundingClientRect().top;

      const ripple = document.createElement("span");
      ripple.style.left = x + "px";
      ripple.style.top = y + "px";
      ripple.classList.add("ripple");

      this.appendChild(ripple);

      setTimeout(() => {
        ripple.remove();
      }, 600);
    });
  });

  // Add ripple effect CSS
  const style = document.createElement("style");
  style.textContent = `
        .btn {
            position: relative;
            overflow: hidden;
        }
        
        .btn .ripple {
            position: absolute;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.7);
            transform: scale(0);
            animation: ripple 0.6s linear;
            width: 100px;
            height: 100px;
            margin-left: -50px;
            margin-top: -50px;
            pointer-events: none;
        }
        
        @keyframes ripple {
            to {
                transform: scale(4);
                opacity: 0;
            }
        }
    `;
  document.head.appendChild(style);
});

// Mobile sidebar toggle
const sidebarToggle = document.getElementById("sidebarToggle");
const adminSidebar = document.getElementById("adminSidebar");
const adminMain = document.getElementById("adminMain");

if (sidebarToggle) {
  sidebarToggle.addEventListener("click", () => {
    adminSidebar.classList.toggle("show");
  });
}

// Close sidebar when clicking outside on mobile
document.addEventListener("click", (e) => {
  if (window.innerWidth <= 992) {
    if (!adminSidebar.contains(e.target) && !sidebarToggle.contains(e.target) && adminSidebar.classList.contains("show")) {
      adminSidebar.classList.remove("show");
    }
  }
});

// Auto-hide alerts
document.addEventListener("DOMContentLoaded", () => {
  const alerts = document.querySelectorAll(".alert");
  alerts.forEach((alert) => {
    setTimeout(() => {
      alert.style.opacity = "0";
      setTimeout(() => alert.remove(), 300);
    }, 5000);
  });

  // Initialize scroll animations
  initScrollAnimations();
});

// Scroll animation function
function initScrollAnimations() {
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          entry.target.classList.add("animated");

          // Stagger animation for grid items
          if (entry.target.classList.contains("stats-grid")) {
            const cards = entry.target.querySelectorAll(".stat-card");
            cards.forEach((card, index) => {
              setTimeout(() => {
                card.classList.add("animated");
              }, index * 100);
            });
          }
        }
      });
    },
    {
      threshold: 0.1,
      rootMargin: "0px 0px -50px 0px",
    }
  );

  // Observe all animated elements
  document.querySelectorAll(".animate-on-scroll, .animate-fade-left, .animate-fade-right, .animate-scale, .animate-rotate").forEach((el) => {
    observer.observe(el);
  });
}

// Modal function
function showModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add("show");
    document.body.style.overflow = "hidden";
  }
}

function hideModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove("show");
    document.body.style.overflow = "";
  }
}

// Close modal when clicking outside
document.addEventListener("click", (e) => {
  if (e.target.classList.contains("modal")) {
    e.target.classList.remove("show");
    document.body.style.overflow = "";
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
  const blob = new Blob([html], { type: "application/vnd.ms-excel" });
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = filename || "export_" + new Date().toISOString().split("T")[0] + ".xls";
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
}

// Print function
function printElement(elementId) {
  const printContent = document.getElementById(elementId).outerHTML;
  const printWindow = window.open("", "_blank");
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
