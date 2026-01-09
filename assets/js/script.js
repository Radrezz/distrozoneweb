// WEB_APP/assets/js/main.js

// DOM Ready
document.addEventListener("DOMContentLoaded", function () {
  // Initialize all components
  initMobileMenu();
  initDropdowns();
  initModals();
  initTooltips();
  initFormValidation();
  initAnimations();
  initCart();

  console.log("DistroZone JS initialized");
});

// Mobile Menu Toggle
function initMobileMenu() {
  const mobileMenuBtn = document.getElementById("mobileMenuBtn");
  const mainNav = document.getElementById("mainNav");

  if (mobileMenuBtn && mainNav) {
    mobileMenuBtn.addEventListener("click", function (e) {
      e.stopPropagation();
      mainNav.classList.toggle("active");
      this.querySelector("i").className = mainNav.classList.contains("active") ? "fas fa-times" : "fas fa-bars";
    });

    // Close menu when clicking outside
    document.addEventListener("click", function (e) {
      if (!mainNav.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
        mainNav.classList.remove("active");
        mobileMenuBtn.querySelector("i").className = "fas fa-bars";
      }
    });

    // Close menu on link click (for mobile)
    mainNav.querySelectorAll("a").forEach((link) => {
      link.addEventListener("click", function () {
        mainNav.classList.remove("active");
        mobileMenuBtn.querySelector("i").className = "fas fa-bars";
      });
    });
  }
}

// Dropdowns
function initDropdowns() {
  const dropdowns = document.querySelectorAll(".dropdown");

  dropdowns.forEach((dropdown) => {
    const toggle = dropdown.querySelector(".dropdown-toggle") || dropdown.querySelector("a");
    const menu = dropdown.querySelector(".dropdown-menu");

    if (toggle && menu) {
      toggle.addEventListener("click", function (e) {
        e.preventDefault();
        e.stopPropagation();

        // Close other dropdowns
        document.querySelectorAll(".dropdown-menu").forEach((otherMenu) => {
          if (otherMenu !== menu && otherMenu.classList.contains("show")) {
            otherMenu.classList.remove("show");
          }
        });

        // Toggle current dropdown
        menu.classList.toggle("show");
      });
    }
  });

  // Close dropdowns when clicking outside
  document.addEventListener("click", function () {
    document.querySelectorAll(".dropdown-menu").forEach((menu) => {
      menu.classList.remove("show");
    });
  });
}

// Modals
function initModals() {
  // Modal trigger buttons
  document.querySelectorAll('[data-toggle="modal"]').forEach((trigger) => {
    trigger.addEventListener("click", function () {
      const modalId = this.getAttribute("data-target");
      const modal = document.getElementById(modalId);

      if (modal) {
        modal.style.display = "block";
        modal.classList.add("show");
        document.body.style.overflow = "hidden";
      }
    });
  });

  // Modal close buttons
  document.querySelectorAll(".modal-close, .modal .btn-close").forEach((closeBtn) => {
    closeBtn.addEventListener("click", function () {
      const modal = this.closest(".modal");
      closeModal(modal);
    });
  });

  // Close modal when clicking outside
  document.querySelectorAll(".modal").forEach((modal) => {
    modal.addEventListener("click", function (e) {
      if (e.target === this) {
        closeModal(this);
      }
    });
  });

  // Close modal with Escape key
  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal.show").forEach((modal) => {
        closeModal(modal);
      });
    }
  });
}

function closeModal(modal) {
  if (modal) {
    modal.classList.remove("show");
    setTimeout(() => {
      modal.style.display = "none";
      document.body.style.overflow = "";
    }, 300);
  }
}

// Tooltips
function initTooltips() {
  const tooltips = document.querySelectorAll('[data-toggle="tooltip"]');

  tooltips.forEach((element) => {
    element.addEventListener("mouseenter", function () {
      const tooltip = document.createElement("div");
      tooltip.className = "tooltip";
      tooltip.textContent = this.getAttribute("title");
      document.body.appendChild(tooltip);

      const rect = this.getBoundingClientRect();
      tooltip.style.top = rect.top - tooltip.offsetHeight - 10 + "px";
      tooltip.style.left = rect.left + (rect.width - tooltip.offsetWidth) / 2 + "px";

      this.setAttribute("data-tooltip-id", tooltip.id);
    });

    element.addEventListener("mouseleave", function () {
      const tooltipId = this.getAttribute("data-tooltip-id");
      if (tooltipId) {
        const tooltip = document.getElementById(tooltipId);
        if (tooltip) {
          tooltip.remove();
        }
      }
    });
  });
}

// Form Validation
function initFormValidation() {
  const forms = document.querySelectorAll(".needs-validation");

  forms.forEach((form) => {
    form.addEventListener("submit", function (e) {
      if (!form.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
      }

      form.classList.add("was-validated");
    });
  });
}

// Animations on Scroll
function initAnimations() {
  const observerOptions = {
    root: null,
    rootMargin: "0px",
    threshold: 0.1,
  };

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("animate-visible");
        observer.unobserve(entry.target);
      }
    });
  }, observerOptions);

  // Observe elements with animation classes
  document.querySelectorAll(".animate-on-scroll").forEach((el) => {
    observer.observe(el);
  });

  // Animate cards on hover
  document.querySelectorAll(".card").forEach((card) => {
    card.addEventListener("mouseenter", function () {
      this.style.transform = "translateY(-10px)";
    });

    card.addEventListener("mouseleave", function () {
      this.style.transform = "translateY(0)";
    });
  });
}

// Cart Functions
function initCart() {
  // Load cart from localStorage or session
  let cart = JSON.parse(localStorage.getItem("distrozone_cart")) || [];

  // Update cart count
  updateCartCount();

  // Add to cart buttons
  document.querySelectorAll(".add-to-cart").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.getAttribute("data-id");
      const productName = this.getAttribute("data-name");
      const productPrice = parseFloat(this.getAttribute("data-price"));
      const quantity = parseInt(this.getAttribute("data-quantity")) || 1;

      addToCart(productId, productName, productPrice, quantity);
    });
  });

  // Remove from cart buttons
  document.querySelectorAll(".remove-from-cart").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.getAttribute("data-id");
      removeFromCart(productId);
    });
  });

  // Update quantity buttons
  document.querySelectorAll(".update-quantity").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.getAttribute("data-id");
      const change = parseInt(this.getAttribute("data-change")) || 1;
      updateQuantity(productId, change);
    });
  });
}

function addToCart(productId, productName, price, quantity = 1) {
  let cart = JSON.parse(localStorage.getItem("distrozone_cart")) || [];

  // Check if product already in cart
  const existingItem = cart.find((item) => item.id === productId);

  if (existingItem) {
    existingItem.quantity += quantity;
  } else {
    cart.push({
      id: productId,
      name: productName,
      price: price,
      quantity: quantity,
      timestamp: Date.now(),
    });
  }

  // Save to localStorage
  localStorage.setItem("distrozone_cart", JSON.stringify(cart));

  // Update UI
  updateCartCount();

  // Show notification
  showNotification("Produk berhasil ditambahkan ke keranjang!", "success");

  // If on cart page, refresh cart display
  if (window.location.pathname.includes("cart.php")) {
    location.reload();
  }
}

function removeFromCart(productId) {
  let cart = JSON.parse(localStorage.getItem("distrozone_cart")) || [];

  // Filter out the item
  cart = cart.filter((item) => item.id !== productId);

  // Save to localStorage
  localStorage.setItem("distrozone_cart", JSON.stringify(cart));

  // Update UI
  updateCartCount();

  // Show notification
  showNotification("Produk dihapus dari keranjang", "info");

  // If on cart page, refresh cart display
  if (window.location.pathname.includes("cart.php")) {
    location.reload();
  }
}

function updateQuantity(productId, change) {
  let cart = JSON.parse(localStorage.getItem("distrozone_cart")) || [];

  const item = cart.find((item) => item.id === productId);

  if (item) {
    item.quantity += change;

    // Ensure quantity is at least 1
    if (item.quantity < 1) {
      item.quantity = 1;
    }

    // Save to localStorage
    localStorage.setItem("distrozone_cart", JSON.stringify(cart));

    // Update UI
    updateCartCount();

    // If on cart page, update total
    if (window.location.pathname.includes("cart.php")) {
      location.reload();
    }
  }
}

function updateCartCount() {
  const cart = JSON.parse(localStorage.getItem("distrozone_cart")) || [];
  const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);

  // Update all cart count elements
  document.querySelectorAll(".cart-count").forEach((element) => {
    if (totalItems > 0) {
      element.textContent = totalItems;
      element.style.display = "flex";
    } else {
      element.style.display = "none";
    }
  });
}

// Notification System
function showNotification(message, type = "info") {
  // Create notification element
  const notification = document.createElement("div");
  notification.className = `notification notification-${type}`;
  notification.innerHTML = `
        <i class="fas fa-${getNotificationIcon(type)}"></i>
        <span>${message}</span>
        <button class="notification-close">&times;</button>
    `;

  // Add to container or body
  const container = document.querySelector(".notification-container") || document.body;
  container.appendChild(notification);

  // Add styles if not already present
  if (!document.querySelector("#notification-styles")) {
    const styles = document.createElement("style");
    styles.id = "notification-styles";
    styles.textContent = `
            .notification {
                position: fixed;
                top: 20px;
                right: 20px;
                background: white;
                color: #333;
                padding: 15px 20px;
                border-radius: 8px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
                display: flex;
                align-items: center;
                gap: 10px;
                z-index: 9999;
                animation: slideInRight 0.3s ease;
                max-width: 350px;
            }
            .notification-success {
                border-left: 4px solid #28a745;
            }
            .notification-error {
                border-left: 4px solid #dc3545;
            }
            .notification-warning {
                border-left: 4px solid #ffc107;
            }
            .notification-info {
                border-left: 4px solid #17a2b8;
            }
            .notification-close {
                background: none;
                border: none;
                font-size: 1.5rem;
                cursor: pointer;
                margin-left: auto;
                color: #999;
            }
            @keyframes slideInRight {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
        `;
    document.head.appendChild(styles);
  }

  // Auto remove after 5 seconds
  setTimeout(() => {
    notification.style.animation = "slideInRight 0.3s ease reverse";
    setTimeout(() => notification.remove(), 300);
  }, 5000);

  // Close button
  notification.querySelector(".notification-close").addEventListener("click", function () {
    notification.style.animation = "slideInRight 0.3s ease reverse";
    setTimeout(() => notification.remove(), 300);
  });
}

function getNotificationIcon(type) {
  switch (type) {
    case "success":
      return "check-circle";
    case "error":
      return "exclamation-circle";
    case "warning":
      return "exclamation-triangle";
    default:
      return "info-circle";
  }
}

// AJAX Helper
function ajaxRequest(url, method = "GET", data = null) {
  return new Promise((resolve, reject) => {
    const xhr = new XMLHttpRequest();
    xhr.open(method, url);
    xhr.setRequestHeader("X-Requested-With", "XMLHttpRequest");

    if (data && method === "POST") {
      xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
    }

    xhr.onload = function () {
      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          const response = JSON.parse(xhr.responseText);
          resolve(response);
        } catch (e) {
          resolve(xhr.responseText);
        }
      } else {
        reject(xhr.statusText);
      }
    };

    xhr.onerror = function () {
      reject("Network error");
    };

    xhr.send(data);
  });
}

// Format Rupiah
function formatRupiah(amount) {
  return "Rp " + amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// Debounce function
function debounce(func, wait) {
  let timeout;
  return function executedFunction(...args) {
    const later = () => {
      clearTimeout(timeout);
      func(...args);
    };
    clearTimeout(timeout);
    timeout = setTimeout(later, wait);
  };
}

// Export for use in other files
window.DistroZone = {
  addToCart,
  removeFromCart,
  updateQuantity,
  showNotification,
  ajaxRequest,
  formatRupiah,
};
