<?php
session_start();
$loggedIn = isset($_SESSION['user_id']);
$userName = $loggedIn ? $_SESSION['user_name'] : '';

require_once 'connection.php';

function getSchedules($conn)
{
    $schedules = [];

    $query = "SELECT id, game as sport, date, time FROM game_schedules WHERE date >= CURDATE() ORDER BY date ASC LIMIT 6";
    $result = $conn->query($query);

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $schedules[] = $row;
        }
    }

    return $schedules;
}

$schedules = getSchedules($conn);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SportPro</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="Project CSS/style.css">
    <style>
        .event-schedule {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 20px;
        }

        .event-card {
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            padding: 20px;
            transition: transform 0.3s ease;
        }

        .event-card:hover {
            transform: translateY(-5px);
        }

        .event-card .event-date {
            font-size: 0.9rem;
            color: #666;
            margin-bottom: 5px;
        }

        .event-card .event-time {
            color: #333;
            font-weight: 500;
            margin-bottom: 10px;
        }

        .event-card .event-icon {
            margin-bottom: 15px;
            color: #4a6cf7;
            font-size: 1.5rem;
        }

        .no-events {
            grid-column: 1 / -1;
            text-align: center;
            padding: 30px;
            color: #666;
        }
    </style>
</head>

<body>
    <nav class="navbar">
        <div class="navbar-container">
            <div class="navbar-logo">
                <span>SportPro</span>
            </div>
            <ul class="navbar-menu">
                <li><a href="#">Home</a></li>
                <li><a href="#">About Us</a></li>
                <li><a href="#">Sports</a></li>
                <li><a href="#">Schedules</a></li>
                <li><a href="#">Contact</a></li>
                <?php if (!$loggedIn): ?>
                    <li><a href="login_registration.php" class="register-btn">Register</a></li>
                <?php else: ?>
                    <li><a href="logout.php" class="register-btn">Logout</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>

    <section class="hero">
        <div class="hero-content">
            <div class="hero-text">
                <?php if ($loggedIn): ?>
                    <h1>Welcome, <br><?php echo htmlspecialchars($userName); ?>!</h1>
                <?php else: ?>
                    <h1>Elevate Your Sports Management</h1>
                <?php endif; ?>
                <p>Comprehensive platform to manage teams, track performance, and streamline operations with cutting-edge technology.</p>
                <a href="<?php echo $loggedIn ? 'sport_registration.php' : 'login_registration.php'; ?>" class="btn">
                    <?php echo $loggedIn ? 'Sport Registration Here' : 'Get Started'; ?>
                </a>
            </div>
            <div class="hero-image">
                <img src="Project Images/Player Image.png" alt="Sports Management Dashboard">
            </div>
        </div>
    </section>

    <section class="section">
        <div class="section-title">
            <h2>Upcoming Events</h2>
            <p>Stay informed about upcoming tournaments, matches, and team events with our integrated scheduling system.</p>
        </div>
        <div class="event-schedule">
            <?php if (empty($schedules)): ?>
                <div class="no-events">
                    <i class="fas fa-calendar-times" style="font-size: 2rem; color: #ccc; margin-bottom: 15px;"></i>
                    <h3>No upcoming events</h3>
                    <p>Check back later for new event schedules.</p>
                </div>
            <?php else: ?>
                <?php foreach ($schedules as $schedule): ?>
                    <div class="event-card">
                        <div class="event-icon">
                            <?php
                            $iconClass = 'fa-football-ball';
                            switch (strtolower($schedule['sport'])) {
                                case 'cricket':
                                    $iconClass = 'fa-baseball-ball';
                                    break;
                                case 'volleyball':
                                    $iconClass = 'fa-volleyball-ball';
                                    break;
                                case 'kabaddi':
                                    $iconClass = 'fa-running';
                                    break;
                                case 'chess':
                                    $iconClass = 'fa-chess';
                                    break;
                                case 'badminton':
                                    $iconClass = 'fa-table-tennis';
                                    break;
                                case 'carrom':
                                    $iconClass = 'fa-square';
                                    break;
                            }
                            ?>
                            <i class="fas <?php echo $iconClass; ?>"></i>
                        </div>
                        <h3><?php echo htmlspecialchars($schedule['sport']); ?> Tournament</h3>
                        <div class="event-date">
                            <i class="far fa-calendar-alt"></i>
                            <?php
                            $date = new DateTime($schedule['date']);
                            echo $date->format('F j, Y');
                            ?>
                        </div>
                        <div class="event-time">
                            <i class="far fa-clock"></i>
                            <?php
                            $time = new DateTime($schedule['time']);
                            echo $time->format('g:i A');
                            ?>
                        </div>
                        <?php if ($loggedIn): ?>
                            <a href="sport_registration.php?sport=<?php echo urlencode($schedule['sport']); ?>" class="btn" style="margin-top: 15px; font-size: 0.9rem;">Register Now</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <section class="section">
        <div class="section-title">
            <h2>Contact Us</h2>
            <p>Have questions or need support? Reach out to our team and we'll be happy to help.</p>
        </div>
        <div class="contact-form">
            <form>
                <input type="text" placeholder="Your Name" required>
                <input type="email" placeholder="Your Email" required>
                <textarea placeholder="Your Message" rows="5" required></textarea>
                <button type="submit" class="btn">Send Message</button>
            </form>
        </div>
    </section>

    <footer class="footer">
        <div class="footer-content">
            <div class="footer-section">
                <h4>About SportPro</h4>
                <p>Revolutionizing sports management through innovative technology and comprehensive solutions.</p>
            </div>
            <div class="footer-section">
                <h4>Quick Links</h4>
                <ul>
                    <li><a href="#">Dashboard</a></li>
                    <li><a href="#">Schedules</a></li>
                    <li><a href="#">Contact us</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Connect With Us</h4>
                <ul>
                    <li><a href="#">Facebook</a></li>
                    <li><a href="#">Instagram</a></li>
                    <li><a href="#">LinkedIn</a></li>
                </ul>
            </div>
            <div class="footer-section">
                <h4>Contact Info</h4>
                <ul>
                    <li>Email: support@sportpro.com</li>
                    <li>Phone: +9
                        1 (555) 123-4567</li>
                </ul>
            </div>
        </div>
    </footer>
</body>

</html>