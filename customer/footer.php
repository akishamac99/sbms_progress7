<?php
// customer/footer.php - Customer Portal Footer (Fixed for sidebar)
?>
    </div>
    <!-- End of main-content -->
    </div>
    <!-- End of dashboard-container -->
    
    <footer class="portal-footer">
        <div class="footer-container">
            <div class="footer-row">
                <div class="footer-col">
                    <h4>Janet Angel's Beauty Salon</h4>
                    <p>Your premier beauty destination in Baguio City since 2005</p>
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
                        <li><a href="services.php">Book Services</a></li>
                        <li><a href="bookings.php">My Bookings</a></li>
                        <li><a href="notifications.php">Notifications</a></li>
                        <li><a href="feedback.php">My Feedback</a></li>
                        <li><a href="profile.php">My Profile</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact Us</h4>
                    <p><i class="fas fa-map-marker-alt"></i> Abanao-Zandueta-Kayong-Chugum-Otek, Baguio City</p>
                    <p><i class="fas fa-phone-alt"></i> +63 912 345 6789</p>
                    <p><i class="fas fa-envelope"></i> info@janetsalon.com</p>
                </div>
                <div class="footer-col">
                    <h4>Business Hours</h4>
                    <p><i class="far fa-calendar-alt"></i> Monday - Sunday</p>
                    <p><i class="far fa-clock"></i> 7:00 AM - 10:00 PM</p>
                    <p><small>Including Holidays</small></p>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Janet Angel's Beauty Salon. All rights reserved.</p>
            <p><small>Baguio's Premier Beauty Destination</small></p>
        </div>
    </footer>
    
    <style>
    .portal-footer {
        background: #2E1A22;
        color: #9E7A84;
        margin-top: 0;
        border-top: 3px solid #C5A15B;
        margin-left: 260px;
        width: calc(100% - 260px);
    }
    .footer-container {
        max-width: 1200px;
        margin: 0 auto;
        padding: 40px 20px 20px;
    }
    .footer-row {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 30px;
    }
    .footer-col h4 {
        color: #C5A15B;
        font-family: 'Playfair Display', serif;
        margin-bottom: 15px;
        font-size: 16px;
        letter-spacing: 1px;
    }
    .footer-col p, .footer-col ul {
        font-size: 12px;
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
        color: #9E7A84;
        text-decoration: none;
        transition: color 0.2s;
    }
    .footer-col ul li a:hover {
        color: #C5A15B;
    }
    .footer-col i {
        width: 25px;
        color: #C5A15B;
    }
    .social-icons {
        display: flex;
        gap: 15px;
        margin-top: 15px;
    }
    .social-icons a {
        color: #9E7A84;
        font-size: 16px;
        transition: color 0.2s;
    }
    .social-icons a:hover {
        color: #C5A15B;
    }
    .footer-bottom {
        text-align: center;
        padding: 20px;
        border-top: 1px solid rgba(197, 161, 91, 0.2);
        font-size: 11px;
        margin-top: 10px;
    }
    @media (max-width: 768px) {
        .portal-footer {
            margin-left: 70px;
            width: calc(100% - 70px);
        }
        .footer-row {
            grid-template-columns: 1fr;
            text-align: center;
        }
        .social-icons {
            justify-content: center;
        }
        .footer-col i {
            width: auto;
            margin-right: 5px;
        }
    }
    </style>
    <script src="../assets/js/ui-enhancements.js"></script>
</body>
</html>