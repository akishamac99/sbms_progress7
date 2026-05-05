<?php
// owner/footer.php - Owner Portal Footer (Fixed for sidebar)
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
                    <p>Owner Portal - Full System Control</p>
                    <div class="footer-icons">
                        <i class="fas fa-crown"></i>
                        <i class="fas fa-chart-pie"></i>
                        <i class="fas fa-shield-alt"></i>
                        <i class="fas fa-database"></i>
                    </div>
                </div>
                <div class="footer-col">
                    <h4>System Management</h4>
                    <ul>
                        <li><a href="dashboard.php">Dashboard</a></li>
                        <li><a href="bookings.php">All Bookings</a></li>
                        <li><a href="payments.php">Payments</a></li>
                        <li><a href="reports.php">Reports</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Administration</h4>
                    <ul>
                        <li><a href="staff.php">Staff Management</a></li>
                        <li><a href="services.php">Service Management</a></li>
                        <li><a href="promos.php">Promotions</a></li>
                        <li><a href="policies.php">System Policies</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>System Statistics</h4>
                    <p><i class="fas fa-users"></i> Active Staff: 
                        <?php 
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM salon_staff WHERE is_active = 1");
                        $stmt->execute();
                        echo $stmt->fetchColumn();
                        ?>
                    </p>
                    <p><i class="fas fa-user-friends"></i> Total Customers: 
                        <?php 
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM customer WHERE accountStatus = 'active'");
                        $stmt->execute();
                        echo $stmt->fetchColumn();
                        ?>
                    </p>
                    <p><i class="fas fa-calendar-check"></i> Total Bookings: 
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM booking");
                        $stmt->execute();
                        echo $stmt->fetchColumn();
                        ?>
                    </p>
                    <p><i class="fas fa-tags"></i> Active Services: 
                        <?php
                        $stmt = $conn->prepare("SELECT COUNT(*) FROM service WHERE is_active = 1");
                        $stmt->execute();
                        echo $stmt->fetchColumn();
                        ?>
                    </p>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo date('Y'); ?> Janet Angel's Beauty Salon | Owner Portal</p>
            <p><small>Logged in as: <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'Owner'); ?> | Full Access Rights</small></p>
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