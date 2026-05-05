<?php
// includes/footer.php - Landing Page Footer
?>
    <footer class="landing-footer">
        <div class="footer-container">
            <div class="footer-row">
                <div class="footer-col">
                    <h3>Janet Angel's Beauty Salon</h3>
                    <p>Baguio's premium beauty destination since 2005</p>
                    <div class="social-icons">
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-tiktok"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#gallery">Gallery</a></li>
                        <li><a href="#location">Location</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Our Services</h4>
                    <ul>
                        <li><a href="#">Hair Styling & Color</a></li>
                        <li><a href="#">Makeup Artistry</a></li>
                        <li><a href="#">Manicure & Pedicure</a></li>
                        <li><a href="#">Eyelash Extensions</a></li>
                        <li><a href="#">Facial Treatments</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact Info</h4>
                    <p><i class="fas fa-map-marker-alt"></i> Abanao-Zandueta-Kayong-Chugum-Otek, Baguio City</p>
                    <p><i class="fas fa-phone-alt"></i> +63 912 345 6789</p>
                    <p><i class="fas fa-envelope"></i> info@janetsalon.com</p>
                    <p><i class="far fa-clock"></i> Mon-Sun: 7AM - 10PM</p>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Janet Angel's Beauty Salon. All rights reserved.</p>
            <p><small>Designed with <i class="fas fa-heart" style="color: var(--rose-gold);"></i> for Baguio's beauty enthusiasts</small></p>
        </div>
    </footer>

    <style>
    .landing-footer {
        background: #2E1A22;
        color: #CBB5BD;
        margin-top: 0;
    }
    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px;
    }
    .footer-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 30px;
    }
    .footer-col h3, .footer-col h4 {
        color: #C5A15B;
        font-family: 'Playfair Display', serif;
        margin-bottom: 15px;
        font-size: 18px;
    }
    .footer-col p, .footer-col ul {
        font-size: 13px;
        line-height: 1.8;
    }
    .footer-col ul {
        list-style: none;
        padding: 0;
    }
    .footer-col ul li {
        margin-bottom: 8px;
    }
    .footer-col ul li a {
        color: #CBB5BD;
        text-decoration: none;
        transition: color 0.2s;
    }
    .footer-col ul li a:hover {
        color: #C5A15B;
    }
    .social-icons {
        display: flex;
        gap: 15px;
        margin-top: 15px;
    }
    .social-icons a {
        color: #CBB5BD;
        font-size: 18px;
        transition: color 0.2s;
    }
    .social-icons a:hover {
        color: #C5A15B;
    }
    .footer-bottom {
        text-align: center;
        padding: 20px;
        border-top: 1px solid rgba(197, 161, 91, 0.2);
        font-size: 12px;
    }
    @media (max-width: 768px) {
        .footer-row {
            grid-template-columns: 1fr;
            text-align: center;
        }
        .social-icons {
            justify-content: center;
        }
    }
    </style>
</body>
</html>