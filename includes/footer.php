<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-content">
            <div class="footer-section animate-fade-up">
                <div class="footer-logo">
                    <i class="fas fa-tshirt"></i>
                    <span>Distro<span class="highlight">Zone</span></span>
                </div>
                <p>Toko kaos distro premium dengan kualitas terbaik dan desain eksklusif.</p>
                <div class="social-links">
                    <a href="#" class="social-link animate-slide-left"><i class="fab fa-instagram"></i></a>
                    <a href="#" class="social-link animate-slide-up"><i class="fab fa-facebook"></i></a>
                    <a href="#" class="social-link animate-slide-up"><i class="fab fa-tiktok"></i></a>
                    <a href="#" class="social-link animate-slide-right"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="footer-section animate-fade-up">
                <h4>Link Cepat</h4>
                <ul>
                    <li class="animate-slide-left"><a href="#hero">Beranda</a></li>
                    <li class="animate-slide-left"><a href="#products">Produk</a></li>
                    <li class="animate-slide-left"><a href="#about">Tentang Kami</a></li>
                    <li class="animate-slide-left"><a href="#contact">Kontak</a></li>
                </ul>
            </div>

            <div class="footer-section animate-fade-up">
                <h4>Metode Pembayaran</h4>
                <div class="payment-methods">
                    <div class="payment-method animate-slide-right"><i class="fas fa-qrcode"></i> QRIS</div>
                    <div class="payment-method animate-slide-right"><i class="fas fa-university"></i>
                        Transfer Bank</div>
                </div>
            </div>
        </div>

        <div class="footer-bottom">
            <p class="animate-fade-up">&copy; <?php echo date('Y'); ?>
                <?php echo $settings['store_name'] ?? 'DistroZone'; ?>. All rights reserved.
            </p>
            <p class="animate-fade-up">Made with <i class="fas fa-heart heartbeat"></i> for fashion lovers
            </p>
        </div>
    </div>
</footer>

<style>
    /* ===== VARIABLES ===== */
    :root {
        --color-dark: #452829;
        --color-gray: #57595B;
        --color-cream: #E8D1C5;
        --color-light: #F3E8DF;
        --color-white: #FFFFFF;
        --color-accent: rgb(220, 152, 97);
        --color-success: #28a745;
        --color-danger: #dc3545;
        --color-warning: #ffc107;
        --color-info: #17a2b8;

        /* Shadows */
        --shadow-sm: 0 2px 4px rgba(69, 40, 41, 0.1);
        --shadow-md: 0 4px 12px rgba(69, 40, 41, 0.15);
        --shadow-lg: 0 8px 24px rgba(69, 40, 41, 0.2);
        --shadow-xl: 0 16px 48px rgba(69, 40, 41, 0.25);

        /* Transitions */
        --transition-fast: 0.2s ease;
        --transition-normal: 0.3s ease;
        --transition-slow: 0.5s ease;

        /* Border Radius */
        --radius-sm: 8px;
        --radius-md: 12px;
        --radius-lg: 16px;
        --radius-xl: 24px;
        --radius-full: 50%;
    }

    /* ===== FOOTER ===== */
    .footer {
        background: var(--color-dark);
        color: var(--color-light);
        padding: 3rem 0 1rem;
        margin-top: 4rem;
    }

    .footer-content {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 3rem;
        margin-bottom: 3rem;
    }

    .footer-logo {
        display: flex;
        align-items: center;
        gap: 10px;
        font-size: 1.8rem;
        font-weight: 700;
        margin-bottom: 1rem;
        color: var(--color-light);
    }

    .footer-logo i {
        color: var(--color-cream);
    }

    .footer-section h4 {
        color: var(--color-cream);
        margin-bottom: 1.5rem;
        font-size: 1.2rem;
    }

    .footer-section ul {
        list-style: none;
    }

    .footer-section ul li {
        margin-bottom: 0.8rem;
    }

    .footer-section ul li a {
        color: var(--color-light);
        text-decoration: none;
        transition: color var(--transition-normal);
    }

    .footer-section ul li a:hover {
        color: var(--color-cream);
        padding-left: 5px;
    }

    .social-links {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
    }

    .social-link {
        width: 40px;
        height: 40px;
        background: var(--color-gray);
        border-radius: var(--radius-full);
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--color-light);
        text-decoration: none;
        transition: all var(--transition-normal);
    }

    .social-link:hover {
        background: var(--color-cream);
        color: var(--color-dark);
        transform: translateY(-3px);
    }

    .payment-methods {
        display: flex;
        flex-direction: column;
        gap: 0.8rem;
    }

    .payment-method {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 8px 16px;
        background: rgba(255, 255, 255, 0.1);
        border-radius: var(--radius-md);
    }

    .footer-bottom {
        text-align: center;
        padding-top: 2rem;
        border-top: 1px solid rgba(255, 255, 255, 0.1);
        color: rgba(255, 255, 255, 0.7);
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 1rem;
    }

    .heartbeat {
        color: #ff4757;
        animation: heartbeat 1.5s infinite;
    }
</style>