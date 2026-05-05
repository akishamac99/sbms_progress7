<?php
// staff/footer.php - Staff Portal Footer (Fixed for sidebar)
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
                    <p>Staff Portal</p>
                    <div class="footer-icons">
                        <i class="fas fa-scissors"></i>
                        <i class="fas fa-spa"></i>
                        <i class="fas fa-paint-brush"></i>
                        <i class="fas fa-hand-holding-heart"></i>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="dashboard.php">My Appointments</a></li>
                        <li><a href="attendance.php">Mark Attendance</a></li>
                        <li><a href="availability.php">My Availability</a></li>
                        <li><a href="profile.php">My Profile</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">Contact Manager</a></li>
                        <li><a href="#">Report Issue</a></li>
                        <li><a href="#">View Schedule</a></li>
                        <li><a href="#">Staff Guidelines</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Staff Reminders</h4>
                    <p><i class="fas fa-clock"></i> Be on time for appointments</p>
                    <p><i class="fas fa-check-circle"></i> Mark attendance promptly</p>
                    <p><i class="fas fa-calendar-alt"></i> Update availability in advance</p>
                    <p><i class="fas fa-smile"></i> Provide excellent service</p>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Janet Angel's Beauty Salon | Staff Portal</p>
            <p><small>Logged in as: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Staff'); ?></small></p>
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
    .footer-icons {
        display: flex;
        gap: 15px;
        margin-top: 15px;
        font-size: 20px;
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
        .footer-icons {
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