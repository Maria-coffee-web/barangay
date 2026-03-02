<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Fetch announcements from database
$announcements = $conn->query("
    SELECT * FROM announcements 
    WHERE is_published = 1 
    ORDER BY created_at DESC LIMIT 3
");

// Fetch services from database
$services = $conn->query("
    SELECT * FROM services 
    WHERE is_active = 1 
    ORDER BY sort_order
");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barangay San RoAVque - Community Portal</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * {
            font-family: 'Inter', sans-serif;
        }

        /* Custom olive green colors */
        .bg-olive {
            background-color: #556B2F;
        }

        .bg-olive-light {
            background-color: #6B8E23;
        }

        .bg-olive-soft {
            background-color: #A9BA9D;
        }

        .text-olive {
            color: #556B2F;
        }

        .text-olive-light {
            color: #6B8E23;
        }

        .border-olive {
            border-color: #556B2F;
        }

        .hover\:bg-olive-dark:hover {
            background-color: #3D4F23;
        }

        .hover\:text-olive-dark:hover {
            color: #3D4F23;
        }

        /* Font weight classes */
        .font-extrabold {
            font-weight: 800;
        }

        .font-bold {
            font-weight: 700;
        }

        .font-semibold {
            font-weight: 600;
        }

        .font-medium {
            font-weight: 500;
        }

        .font-normal {
            font-weight: 400;
        }

        .font-light {
            font-weight: 300;
        }

        /* Letter spacing */
        .tracking-tight {
            letter-spacing: -0.025em;
        }

        .tracking-normal {
            letter-spacing: 0;
        }

        .tracking-wide {
            letter-spacing: 0.025em;
        }

        /* Hero background with overlay */
        .hero-bg {
            background-image: linear-gradient(rgba(85, 107, 47, 0.85), rgba(85, 107, 47, 0.85)), url('../assets/images/background.jpg');
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
        }

        /* Circular logo */
        .logo-circle {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid white;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .logo-circle-large {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            border: 4px solid white;
            box-shadow: 0 10px 15px rgba(0, 0, 0, 0.2);
        }

        /* Navigation enhancements */
        .nav-link {
            position: relative;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .nav-link.active {
            color: white;
            font-weight: 600;
            font-size: 1.125rem;
            /* 1.125x ng normal */
        }

        /* Active state underline - active lang meron */
        .nav-link.active::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 2px;
            background-color: white;
            animation: slideIn 0.3s ease-out;
        }

        /* No underline on hover */
        .nav-link:hover {
            color: white;
        }

        /* No hover underline effect */

        /* Smooth scroll behavior */
        html {
            scroll-behavior: smooth;
        }

        /* Underline animation */
        @keyframes slideIn {
            from {
                width: 0;
                opacity: 0;
            }

            to {
                width: 100%;
                opacity: 1;
            }
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Navigation - Olive Green -->
    <nav class="bg-olive text-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-3">
                    <!-- Circular Logo -->
                    <img src="../assets/images/logo.jpg" alt="Barangay San Roque Logo" class="logo-circle">
                    <h1 class="text-xl font-extrabold tracking-tight text-white">Barangay San Roque</h1>
                </div>
                <div class="hidden md:block">
                    <div class="ml-10 flex items-baseline space-x-1">
                        <a href="#home"
                            class="nav-link relative px-3 py-2 text-base font-medium text-white/90 hover:text-white transition-all duration-300">
                            <span>Home</span>
                        </a>
                        <a href="#announcements"
                            class="nav-link relative px-3 py-2 text-base font-medium text-white/90 hover:text-white transition-all duration-300">
                            <span>Announcements</span>
                        </a>
                        <a href="#services"
                            class="nav-link relative px-3 py-2 text-base font-medium text-white/90 hover:text-white transition-all duration-300">
                            <span>Services</span>
                        </a>
                        <a href="#contact"
                            class="nav-link relative px-3 py-2 text-base font-medium text-white/90 hover:text-white transition-all duration-300">
                            <span>Contact</span>
                        </a>
                    </div>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="login.php" class="bg-white text-olive px-4 py-2 rounded-lg hover:bg-gray-100 transition-all duration-300 font-bold hover:shadow-lg hover:-translate-y-0.5">
                        <i class="fas fa-sign-in-alt mr-2"></i>Login
                    </a>
                    <a href="register.php" class="border-2 border-white text-white px-4 py-2 rounded-lg hover:bg-white hover:text-olive transition-all duration-300 font-bold hover:shadow-lg hover:-translate-y-0.5">
                        <i class="fas fa-user-plus mr-2"></i>Register
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section - With Background Image -->
    <div class="hero-bg text-white">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20">
            <div class="text-center">
                <!-- Large Circular Logo -->
                <div class="flex justify-center mb-6">
                    <img src="../assets/images/logo.jpg" alt="Barangay San Roque Logo" class="logo-circle-large">
                </div>
                <h2 class="text-5xl font-extrabold tracking-tight mb-4">Welcome to Barangay San Roque</h2>
                <p class="text-xl font-light mb-8 max-w-3xl mx-auto opacity-90">Your digital gateway to barangay services, announcements, and community information</p>

                <!-- Stats Cards - White with Olive Text -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 max-w-3xl mx-auto mt-12">
                    <div class="bg-white rounded-lg p-6 shadow-lg transform hover:scale-105 transition duration-300">
                        <i class="fas fa-users text-olive text-4xl mb-2"></i>
                        <div class="text-3xl font-extrabold text-olive tracking-tight">5,000+</div>
                        <div class="text-sm font-medium text-gray-600 uppercase tracking-wide">Residents</div>
                    </div>
                    <div class="bg-white rounded-lg p-6 shadow-lg transform hover:scale-105 transition duration-300">
                        <i class="fas fa-file-alt text-olive text-4xl mb-2"></i>
                        <div class="text-3xl font-extrabold text-olive tracking-tight">1,200+</div>
                        <div class="text-sm font-medium text-gray-600 uppercase tracking-wide">Certificates Issued</div>
                    </div>
                    <div class="bg-white rounded-lg p-6 shadow-lg transform hover:scale-105 transition duration-300">
                        <i class="fas fa-check-circle text-olive text-4xl mb-2"></i>
                        <div class="text-3xl font-extrabold text-olive tracking-tight">98%</div>
                        <div class="text-sm font-medium text-gray-600 uppercase tracking-wide">Satisfaction Rate</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Announcements Section -->
    <div id="announcements" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h2 class="text-3xl font-extrabold text-olive mb-8 flex items-center tracking-tight">
            <i class="fas fa-bullhorn text-olive mr-3 text-4xl"></i>
            Latest Announcements
        </h2>

        <?php if ($announcements && $announcements->num_rows > 0): ?>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <?php while ($row = $announcements->fetch_assoc()): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden hover:shadow-xl transition duration-300 border-t-4 border-olive transform hover:-translate-y-1">
                        <div class="p-6">
                            <div class="flex items-center mb-4">
                                <span class="bg-olive-soft text-olive text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide">
                                    <?php echo date('F j, Y', strtotime($row['created_at'])); ?>
                                </span>
                                <?php if ($row['priority'] == 'high'): ?>
                                    <span class="ml-2 bg-red-100 text-red-600 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wide">
                                        Important
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h3 class="text-xl font-extrabold mb-2 text-olive tracking-tight"><?php echo htmlspecialchars($row['title']); ?></h3>
                            <p class="text-gray-600 mb-4 font-light"><?php echo substr(htmlspecialchars($row['content']), 0, 100); ?>...</p>
                            <a href="#" class="text-olive hover:text-olive-light font-bold flex items-center group">
                                Read More <i class="fas fa-arrow-right ml-2 group-hover:translate-x-2 transition-transform"></i>
                            </a>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p class="text-gray-500 text-center py-8 font-light">No announcements yet.</p>
        <?php endif; ?>
    </div>

    <!-- Services Section - Light Olive Background -->
    <div id="services" class="bg-olive-soft py-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <h2 class="text-3xl font-extrabold text-olive mb-8 flex items-center tracking-tight">
                <i class="fas fa-cogs text-olive mr-3 text-4xl"></i>
                Resident Services
            </h2>

            <?php if ($services && $services->num_rows > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <?php while ($row = $services->fetch_assoc()): ?>
                        <div class="bg-white rounded-lg shadow-md p-6 text-center hover:shadow-xl transition duration-300 transform hover:-translate-y-1">
                            <div class="bg-olive-soft rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-<?php echo $row['icon']; ?> text-olive text-2xl"></i>
                            </div>
                            <h3 class="text-lg font-extrabold mb-2 text-olive tracking-tight"><?php echo htmlspecialchars($row['name']); ?></h3>
                            <p class="text-gray-600 text-sm mb-4 font-light"><?php echo htmlspecialchars($row['description']); ?></p>
                            <span class="inline-block bg-olive text-white text-xs font-bold px-2 py-1 rounded uppercase tracking-wide">
                                <?php echo $row['processing_time']; ?>
                            </span>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p class="text-gray-500 text-center py-8 font-light">No services available.</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Contact Section -->
    <div id="contact" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
        <h2 class="text-3xl font-extrabold text-olive mb-8 flex items-center tracking-tight">
            <i class="fas fa-headset text-olive mr-3 text-4xl"></i>
            Contact & Support
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-300 border-b-4 border-olive transform hover:-translate-y-1">
                <i class="fas fa-map-marker-alt text-olive text-3xl mb-4"></i>
                <h3 class="text-lg font-extrabold mb-2 text-olive tracking-tight">Address</h3>
                <p class="text-gray-600 font-light">123 Barangay Hall Road<br>San Roque, Marikina City</p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-300 border-b-4 border-olive transform hover:-translate-y-1">
                <i class="fas fa-phone text-olive text-3xl mb-4"></i>
                <h3 class="text-lg font-extrabold mb-2 text-olive tracking-tight">Contact Number</h3>
                <p class="text-gray-600 font-light">(02) 1234-5678<br>0917-123-4567</p>
            </div>
            <div class="bg-white rounded-lg shadow-md p-6 hover:shadow-xl transition duration-300 border-b-4 border-olive transform hover:-translate-y-1">
                <i class="fas fa-clock text-olive text-3xl mb-4"></i>
                <h3 class="text-lg font-extrabold mb-2 text-olive tracking-tight">Office Hours</h3>
                <p class="text-gray-600 font-light">Monday - Friday: 8:00 AM - 5:00 PM<br>Saturday: 8:00 AM - 12:00 PM</p>
            </div>
        </div>

        <!-- CTA Section - Olive Green -->
        <div class="mt-8 bg-olive text-white rounded-lg p-8 text-center">
            <i class="fas fa-envelope text-5xl mb-4 opacity-90"></i>
            <h3 class="text-3xl font-extrabold mb-2 tracking-tight">Need Assistance?</h3>
            <p class="mb-4 text-lg font-light opacity-90">Email us at support@barangaysanroque.gov.ph</p>
            <a href="register.php" class="inline-block bg-white text-olive px-8 py-3 rounded-lg font-extrabold hover:bg-gray-100 transition transform hover:scale-105">
                Register Now
            </a>
        </div>
    </div>

    <!-- Footer - Olive Green -->
    <footer class="bg-olive text-white py-8">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h4 class="text-lg font-extrabold mb-4 tracking-tight">Barangay San Roque</h4>
                    <p class="text-olive-soft font-light">Serving the community with transparency and efficiency since 1970.</p>
                </div>
                <div>
                    <h4 class="text-lg font-extrabold mb-4 tracking-tight">Quick Links</h4>
                    <ul class="space-y-2 text-olive-soft font-light">
                        <li><a href="#home" class="hover:text-white transition font-medium">Home</a></li>
                        <li><a href="#announcements" class="hover:text-white transition font-medium">Announcements</a></li>
                        <li><a href="#services" class="hover:text-white transition font-medium">Services</a></li>
                        <li><a href="#contact" class="hover:text-white transition font-medium">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-extrabold mb-4 tracking-tight">Follow Us</h4>
                    <div class="flex space-x-4">
                        <a href="#" class="text-olive-soft hover:text-white transition text-xl"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="text-olive-soft hover:text-white transition text-xl"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-olive-soft hover:text-white transition text-xl"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="border-t border-olive-soft mt-8 pt-8 text-center text-olive-soft font-light">
                <p>&copy; <?php echo date('Y'); ?> Barangay San Roque, Marikina City. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="../assets/js/main.js"></script>

    <!-- Navigation Active State Script -->
    <script>
        // Set active nav link
        function setActive(element) {
            // Remove active class from all nav links
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });

            // Add active class to clicked link
            element.classList.add('active');
        }

        // Handle click on nav links
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const targetId = this.getAttribute('href');

                // Special case for Home - scroll to top
                if (targetId === '#home') {
                    // Remove active from all
                    document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

                    // Add active to Home
                    this.classList.add('active');

                    // Smooth scroll to top
                    window.scrollTo({
                        top: 0,
                        behavior: 'smooth'
                    });

                    // Update URL hash
                    history.pushState(null, null, '#home');
                } else {
                    const targetElement = document.querySelector(targetId);

                    if (targetElement) {
                        // Remove active from all
                        document.querySelectorAll('.nav-link').forEach(l => l.classList.remove('active'));

                        // Add active to clicked
                        this.classList.add('active');

                        // Smooth scroll to target
                        targetElement.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });

                        // Update URL hash without jumping
                        history.pushState(null, null, targetId);
                    }
                }
            });
        });

        // Update active nav link on scroll
        window.addEventListener('scroll', function() {
            const sections = document.querySelectorAll('div[id]');
            const navLinks = document.querySelectorAll('.nav-link');

            let current = '';

            // Check if at top of page
            if (window.pageYOffset < 100) {
                current = 'home';
            } else {
                sections.forEach(section => {
                    const sectionTop = section.offsetTop;
                    const sectionHeight = section.clientHeight;

                    if (pageYOffset >= sectionTop - 200 && pageYOffset < sectionTop + sectionHeight - 200) {
                        current = section.getAttribute('id');
                    }
                });
            }

            navLinks.forEach(link => {
                const linkHref = link.getAttribute('href').replace('#', '');
                if (linkHref === current) {
                    link.classList.add('active');
                } else {
                    link.classList.remove('active');
                }
            });
        });

        // Set initial active state
        document.addEventListener('DOMContentLoaded', function() {
            // Check if at top of page
            if (window.pageYOffset < 100) {
                const homeLink = document.querySelector('.nav-link[href="#home"]');
                if (homeLink) {
                    homeLink.classList.add('active');
                }
            } else {
                const hash = window.location.hash || '#home';
                const activeLink = document.querySelector(`.nav-link[href="${hash}"]`);
                if (activeLink) {
                    activeLink.classList.add('active');
                }
            }

            // Trigger scroll event to set initial active based on position
            window.dispatchEvent(new Event('scroll'));
        });
    </script>
</body>

</html>