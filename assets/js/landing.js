// ===== LANDING PAGE FUNCTIONS =====

// Intersection Observer for scroll animations
const observerOptions = {
  root: null,
  rootMargin: "0px",
  threshold: 0.1,
};

const observer = new IntersectionObserver((entries) => {
  entries.forEach((entry) => {
    if (entry.isIntersecting) {
      entry.target.classList.add("animate-on-scroll");
      observer.unobserve(entry.target);
    }
  });
}, observerOptions);

// Fast loading with minimal delay
document.addEventListener("DOMContentLoaded", function () {
  // Hide loading screen
  setTimeout(() => {
    const loadingScreen = document.getElementById("loadingScreen");
    if (loadingScreen) {
      loadingScreen.classList.add("fade-out");
    }

    // Show body content
    document.body.classList.add("loaded");

    // Add hero loaded class for floating animations
    const heroSection = document.querySelector(".hero-section");
    if (heroSection) {
      heroSection.classList.add("hero-loaded");
    }

    // Remove loading screen after animation
    setTimeout(() => {
      if (loadingScreen) {
        loadingScreen.style.display = "none";
      }
    }, 500);
  }, 300);

  // Observe all elements with animation classes
  const animatedElements = document.querySelectorAll(".animate-fade-up, .animate-slide-up, .animate-slide-left, .animate-slide-right, .animate-slide-in");
  animatedElements.forEach((el) => {
    observer.observe(el);
  });

  // Initialize mobile menu toggle
  const navToggle = document.getElementById("navToggle");
  const navMenu = document.getElementById("navMenu");

  if (navToggle && navMenu) {
    navToggle.addEventListener("click", function () {
      navMenu.classList.toggle("active");
      this.innerHTML = navMenu.classList.contains("active") ? '<i class="fas fa-times"></i>' : '<i class="fas fa-bars"></i>';
    });

    // Close menu when clicking outside
    document.addEventListener("click", function (e) {
      if (!navMenu.contains(e.target) && !navToggle.contains(e.target) && navMenu.classList.contains("active")) {
        navMenu.classList.remove("active");
        navToggle.innerHTML = '<i class="fas fa-bars"></i>';
      }
    });
  }

  // Navbar hide/show on scroll
  let lastScroll = 0;
  const navbar = document.getElementById("navbar");

  if (navbar) {
    window.addEventListener("scroll", () => {
      const currentScroll = window.pageYOffset;

      if (currentScroll <= 100) {
        navbar.classList.remove("hidden");
        return;
      }

      if (currentScroll > lastScroll && currentScroll > 100) {
        // Scrolling down
        navbar.classList.add("hidden");
      } else {
        // Scrolling up
        navbar.classList.remove("hidden");
      }

      lastScroll = currentScroll;
    });
  }

  // Add to cart functionality
  document.querySelectorAll(".btn-add-cart").forEach((button) => {
    button.addEventListener("click", function () {
      const productId = this.getAttribute("data-id");
      addToCart(productId);
    });
  });

  // Quick view functionality
  document.querySelectorAll(".btn-quick-view").forEach((button) => {
    button.addEventListener("click", function (e) {
      e.preventDefault();
      const productId = this.getAttribute("data-id");
      showProductModal(productId);
    });
  });

  // Contact form submission
  const contactForm = document.getElementById("contactForm");
  if (contactForm) {
    contactForm.addEventListener("submit", function (e) {
      e.preventDefault();
      alert("Pesan berhasil dikirim! Kami akan segera menghubungi Anda.");
      contactForm.reset();
    });
  }

  // Scroll indicator click
  const scrollIndicator = document.querySelector(".scroll-indicator");
  if (scrollIndicator) {
    scrollIndicator.addEventListener("click", () => {
      const featuresSection = document.querySelector(".features-section");
      if (featuresSection) {
        window.scrollTo({
          top: featuresSection.offsetTop - 80,
          behavior: "smooth",
        });
      }
    });
  }

  // Smooth scroll for anchor links
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const targetId = this.getAttribute("href");
      if (targetId === "#") return;

      const targetElement = document.querySelector(targetId);
      if (targetElement) {
        window.scrollTo({
          top: targetElement.offsetTop - 80,
          behavior: "smooth",
        });

        // Close mobile menu if open
        const navMenu = document.getElementById("navMenu");
        const navToggle = document.getElementById("navToggle");
        if (navMenu && navMenu.classList.contains("active")) {
          navMenu.classList.remove("active");
          if (navToggle) {
            navToggle.innerHTML = '<i class="fas fa-bars"></i>';
          }
        }
      }
    });
  });

  // ===== AUTH SECTION - FUNCTIONS FOR LOGIN/REGISTER PAGES =====

  // Form validation enhancement (Login)
  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", function (e) {
      const username = document.getElementById("username").value.trim();
      const password = document.getElementById("password").value;

      if (!username || !password) {
        e.preventDefault();
        const submitBtn = document.querySelector(".btn-login");
        const originalHTML = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-exclamation-circle"></i> Harap isi semua field';
        submitBtn.style.background = "var(--color-danger)";

        setTimeout(() => {
          submitBtn.innerHTML = originalHTML;
          submitBtn.style.background = "";
        }, 2000);
      }
    });
  }

  // Forgot password
  const forgotPassword = document.querySelector(".forgot-password");
  if (forgotPassword) {
    forgotPassword.addEventListener("click", function (e) {
      e.preventDefault();
      alert("Fitur reset password akan segera tersedia. Hubungi admin untuk bantuan.");
    });
  }

  // Real-time username check (Register)
  const usernameInput = document.querySelector('input[name="username"]');
  if (usernameInput) {
    let timeout;
    usernameInput.addEventListener("input", function () {
      clearTimeout(timeout);
      timeout = setTimeout(() => {
        checkUsernameAvailability(this.value);
      }, 500);
    });
  }

  // Form validation (Register)
  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    registerForm.addEventListener("submit", function (e) {
      if (!validateForm()) {
        e.preventDefault();
      }
    });
  }
});

// ===== LANDING PAGE SPECIFIC FUNCTIONS =====

// Add to cart function
function addToCart(productId) {
  const button = document.querySelector(`.btn-add-cart[data-id="${productId}"]`);
  if (!button) return;

  const originalHTML = button.innerHTML;
  button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menambahkan...';
  button.disabled = true;

  // Simulate API call
  setTimeout(() => {
    // Update cart count if cart icon exists
    const cartCount = document.getElementById("cartCount");
    if (cartCount) {
      let currentCount = parseInt(cartCount.textContent) || 0;
      cartCount.textContent = currentCount + 1;

      // Add bounce animation
      cartCount.style.animation = "bounceIn 0.5s";
      setTimeout(() => {
        cartCount.style.animation = "";
      }, 500);
    }

    // Show success message
    alert("Produk berhasil ditambahkan ke keranjang!");

    // Reset button
    button.innerHTML = originalHTML;
    button.disabled = false;
  }, 500);
}

// Show product modal
function showProductModal(productId) {
  alert("Quick View untuk produk ID: " + productId + "\nFitur ini akan ditampilkan dalam modal.");
}

// ===== AUTH SECTION - FUNCTIONS FOR LOGIN/REGISTER PAGES =====

// Toggle password visibility
function togglePassword(fieldId) {
  const passwordInput = document.getElementById(fieldId);
  const toggleIcon = passwordInput.parentElement.querySelector(".toggle-password i");

  if (passwordInput.type === "password") {
    passwordInput.type = "text";
    toggleIcon.classList.remove("fa-eye");
    toggleIcon.classList.add("fa-eye-slash");
  } else {
    passwordInput.type = "password";
    toggleIcon.classList.remove("fa-eye-slash");
    toggleIcon.classList.add("fa-eye");
  }
}

// Check password strength
function checkPasswordStrength() {
  const password = document.getElementById("password").value;
  const bars = [document.getElementById("strengthBar1"), document.getElementById("strengthBar2"), document.getElementById("strengthBar3"), document.getElementById("strengthBar4")];
  const strengthText = document.getElementById("strengthText");

  let strength = 0;

  // Reset bars
  bars.forEach((bar) => {
    bar.className = "strength-bar";
  });

  // Check conditions
  if (password.length >= 6) strength++;
  if (password.match(/[a-z]/) && password.match(/[A-Z]/)) strength++;
  if (password.match(/\d/)) strength++;
  if (password.match(/[^a-zA-Z\d]/)) strength++;

  // Update bars
  for (let i = 0; i < strength; i++) {
    if (i < bars.length) {
      bars[i].classList.add("active");

      // Add strength level class
      if (strength === 1) {
        bars[i].classList.add("weak");
        strengthText.textContent = "Lemah";
        strengthText.style.color = "#DC3545";
      } else if (strength <= 3) {
        bars[i].classList.add("medium");
        strengthText.textContent = "Cukup";
        strengthText.style.color = "#FFC107";
      } else {
        bars[i].classList.add("strong");
        strengthText.textContent = "Kuat";
        strengthText.style.color = "#28A745";
      }
    }
  }

  if (password.length === 0) {
    strengthText.textContent = "";
  }
}

// Check password match
function checkPasswordMatch() {
  const password = document.getElementById("password").value;
  const confirmPassword = document.getElementById("confirmPassword").value;
  const matchDiv = document.getElementById("passwordMatch");

  if (confirmPassword === "") {
    matchDiv.innerHTML = "";
    matchDiv.className = "password-match";
  } else if (password === confirmPassword) {
    matchDiv.innerHTML = '<i class="fas fa-check-circle"></i> Password cocok';
    matchDiv.className = "password-match success";
  } else {
    matchDiv.innerHTML = '<i class="fas fa-times-circle"></i> Password tidak cocok';
    matchDiv.className = "password-match error";
  }
}

// Check username availability
function checkUsernameAvailability(username) {
  const statusDiv = document.getElementById("usernameStatus");
  if (username.length < 3) {
    statusDiv.innerHTML = '<i class="fas fa-info-circle"></i> Minimal 3 karakter';
    statusDiv.className = "username-status info";
    return;
  }

  statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memeriksa...';
  statusDiv.className = "username-status checking";

  // Simulate API call
  setTimeout(() => {
    // In real app, this would be an AJAX call to check database
    const takenUsernames = ["admin", "user", "test"]; // Example taken usernames

    if (takenUsernames.includes(username.toLowerCase())) {
      statusDiv.innerHTML = '<i class="fas fa-times-circle"></i> Username sudah digunakan';
      statusDiv.className = "username-status error";
    } else {
      statusDiv.innerHTML = '<i class="fas fa-check-circle"></i> Username tersedia';
      statusDiv.className = "username-status success";
    }
  }, 1000);
}

// Validate register form
function validateForm() {
  const password = document.getElementById("password").value;
  const confirmPassword = document.getElementById("confirmPassword").value;
  const terms = document.getElementById("terms");

  if (password !== confirmPassword) {
    alert("Password dan konfirmasi password tidak cocok!");
    return false;
  }

  if (!terms.checked) {
    alert("Anda harus menyetujui syarat & ketentuan!");
    return false;
  }

  return true;
}
