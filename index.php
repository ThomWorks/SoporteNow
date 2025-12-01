<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SoporteNow - Sistema de Gestión de Tickets</title>
    <link rel="stylesheet" href="css/landing.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <img src="./SoporteNow.png" alt="SoporteNow Logo" class="logo-img">
            </div>
            <ul class="nav-menu" id="navMenu">
                <li><a href="#inicio" class="nav-link">Inicio</a></li>
                <li><a href="#caracteristicas" class="nav-link">Características</a></li>
                <li><a href="#beneficios" class="nav-link">Beneficios</a></li>
                <li><a href="#precios" class="nav-link">Precios</a></li>
                <li><a href="login.php" class="nav-link btn-login">Iniciar Sesión</a></li>
                <li><a href="registro.php" class="nav-link btn-registro">Registrarse</a></li>
            </ul>
            <div class="hamburger" id="hamburger">
                <span></span>
                <span></span>
                <span></span>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero" id="inicio">
        <div class="hero-background">
            <div class="hero-shapes">
                <div class="shape shape-1"></div>
                <div class="shape shape-2"></div>
                <div class="shape shape-3"></div>
            </div>
        </div>
        <div class="hero-container">
            <div class="hero-content">
                <h1 class="hero-title">
                    Gestiona tus <span class="highlight">Tickets</span> de Soporte de Forma Inteligente
                </h1>
                <p class="hero-subtitle">
                    La plataforma completa para organizar, priorizar y resolver solicitudes de soporte técnico. 
                    Mejora la eficiencia de tu equipo y la satisfacción de tus usuarios.
                </p>
                <div class="hero-buttons">
                    <a href="registro.php" class="btn btn-primary btn-large">
                        <span>Comenzar Gratis</span>
                        <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
                            <path d="M7.5 15L12.5 10L7.5 5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                        </svg>
                    </a>
                    <a href="#caracteristicas" class="btn btn-secondary btn-large">
                        <span>Ver Demo</span>
                    </a>
                </div>
                <div class="hero-stats">
                    <div class="stat">
                        <span class="stat-number">5000+</span>
                        <span class="stat-label">Tickets Resueltos</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">98%</span>
                        <span class="stat-label">Satisfacción</span>
                    </div>
                    <div class="stat">
                        <span class="stat-number">24/7</span>
                        <span class="stat-label">Disponibilidad</span>
                    </div>
                </div>
            </div>
            <div class="hero-image">
                <div class="dashboard-preview">
                    <div class="preview-header">
                        <div class="preview-dots">
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>
                    <div class="preview-content">
                        <div class="preview-sidebar">
                            <div class="sidebar-item active"></div>
                            <div class="sidebar-item"></div>
                            <div class="sidebar-item"></div>
                            <div class="sidebar-item"></div>
                        </div>
                        <div class="preview-main">
                            <div class="preview-card">
                                <div class="card-header"></div>
                                <div class="card-content">
                                    <div class="card-line"></div>
                                    <div class="card-line short"></div>
                                </div>
                            </div>
                            <div class="preview-card">
                                <div class="card-header"></div>
                                <div class="card-content">
                                    <div class="card-line"></div>
                                    <div class="card-line short"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="caracteristicas">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Características</span>
                <h2 class="section-title">Todo lo que necesitas para gestionar soporte</h2>
                <p class="section-subtitle">Herramientas poderosas diseñadas para maximizar la productividad de tu equipo</p>
            </div>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        🎫
                    </div>
                    <h3>Gestión de Tickets</h3>
                    <p>Crea, organiza y prioriza tickets de soporte con un sistema intuitivo y eficiente.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        👥
                    </div>
                    <h3>Roles y Permisos</h3>
                    <p>Sistema completo de roles: administradores, técnicos y usuarios con permisos específicos.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        📊
                    </div>
                    <h3>Dashboard Analítico</h3>
                    <p>Visualiza estadísticas en tiempo real y toma decisiones basadas en datos.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        ⚡
                    </div>
                    <h3>Respuesta Rápida</h3>
                    <p>Sistema de notificaciones y respuestas en tiempo real para resolver problemas más rápido.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);">
                        🏷️
                    </div>
                    <h3>Categorización</h3>
                    <p>Organiza tickets por categorías personalizables con colores y descripciones.</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background: linear-gradient(135deg, #30cfd0 0%, #330867 100%);">
                        📎
                    </div>
                    <h3>Adjuntos</h3>
                    <p>Comparte archivos, imágenes y documentos para una comunicación más efectiva.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Benefits Section -->
    <section class="benefits" id="beneficios">
        <div class="container">
            <div class="benefits-content">
                <div class="benefits-text">
                    <span class="section-badge">Beneficios</span>
                    <h2 class="section-title">Por qué elegir SoporteNow</h2>
                    <div class="benefits-list">
                        <div class="benefit-item">
                            <div class="benefit-icon">✅</div>
                            <div>
                                <h4>Fácil de Usar</h4>
                                <p>Interfaz intuitiva que no requiere capacitación compleja</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">💰</div>
                            <div>
                                <h4>Reduce Costos</h4>
                                <p>Optimiza recursos y reduce tiempos de resolución</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">📈</div>
                            <div>
                                <h4>Aumenta Productividad</h4>
                                <p>Mejora la eficiencia de tu equipo de soporte</p>
                            </div>
                        </div>
                        <div class="benefit-item">
                            <div class="benefit-icon">😊</div>
                            <div>
                                <h4>Clientes Felices</h4>
                                <p>Respuestas rápidas = usuarios satisfechos</p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="benefits-visual">
                    <div class="benefit-card card-1">
                        <div class="card-icon">📊</div>
                        <div class="card-text">
                            <div class="card-number">45%</div>
                            <div class="card-label">Más Rápido</div>
                        </div>
                    </div>
                    <div class="benefit-card card-2">
                        <div class="card-icon">⭐</div>
                        <div class="card-text">
                            <div class="card-number">98%</div>
                            <div class="card-label">Satisfacción</div>
                        </div>
                    </div>
                    <div class="benefit-card card-3">
                        <div class="card-icon">💼</div>
                        <div class="card-text">
                            <div class="card-number">30%</div>
                            <div class="card-label">Ahorro</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing" id="precios">
        <div class="container">
            <div class="section-header">
                <span class="section-badge">Precios</span>
                <h2 class="section-title">Planes que se adaptan a tu empresa</h2>
                <p class="section-subtitle">Elige el plan perfecto para tu equipo</p>
            </div>
            <div class="pricing-grid">
                <div class="pricing-card">
                    <div class="pricing-header">
                        <h3>Básico</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">0</span>
                            <span class="period">/mes</span>
                        </div>
                        <p>Perfecto para empezar</p>
                    </div>
                    <ul class="pricing-features">
                        <li><span class="check">✓</span> Hasta 50 tickets/mes</li>
                        <li><span class="check">✓</span> 3 usuarios</li>
                        <li><span class="check">✓</span> Soporte por email</li>
                        <li><span class="check">✓</span> Dashboard básico</li>
                        <li class="disabled"><span class="check">✗</span> Reportes avanzados</li>
                    </ul>
                    <a href="registro.php" class="btn btn-outline">Comenzar Gratis</a>
                </div>
                <div class="pricing-card featured">
                    <div class="popular-badge">Más Popular</div>
                    <div class="pricing-header">
                        <h3>Profesional</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">29</span>
                            <span class="period">/mes</span>
                        </div>
                        <p>Para equipos en crecimiento</p>
                    </div>
                    <ul class="pricing-features">
                        <li><span class="check">✓</span> Tickets ilimitados</li>
                        <li><span class="check">✓</span> 10 usuarios</li>
                        <li><span class="check">✓</span> Soporte prioritario</li>
                        <li><span class="check">✓</span> Dashboard completo</li>
                        <li><span class="check">✓</span> Reportes avanzados</li>
                    </ul>
                    <a href="registro.php" class="btn btn-primary">Comenzar Ahora</a>
                </div>
                <div class="pricing-card">
                    <div class="pricing-header">
                        <h3>Empresarial</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">99</span>
                            <span class="period">/mes</span>
                        </div>
                        <p>Para grandes empresas</p>
                    </div>
                    <ul class="pricing-features">
                        <li><span class="check">✓</span> Todo ilimitado</li>
                        <li><span class="check">✓</span> Usuarios ilimitados</li>
                        <li><span class="check">✓</span> Soporte 24/7</li>
                        <li><span class="check">✓</span> Personalización completa</li>
                        <li><span class="check">✓</span> API y integraciones</li>
                    </ul>
                    <a href="registro.php" class="btn btn-outline">Contactar Ventas</a>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta">
        <div class="container">
            <div class="cta-content">
                <h2>¿Listo para transformar tu soporte técnico?</h2>
                <p>Únete a miles de empresas que ya confían en SoporteNow</p>
                <div class="cta-buttons">
                    <a href="registro.php" class="btn btn-primary btn-large">Comenzar Gratis</a>
                    <a href="login.php" class="btn btn-secondary btn-large">Iniciar Sesión</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-section">
                    <img src="./SoporteNow.png" alt="SoporteNow" class="footer-logo">
                    <p>La mejor plataforma para gestionar tickets de soporte técnico.</p>
                </div>
                <div class="footer-section">
                    <h4>Producto</h4>
                    <ul>
                        <li><a href="#caracteristicas">Características</a></li>
                        <li><a href="#precios">Precios</a></li>
                        <li><a href="login.php">Demo</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Soporte</h4>
                    <ul>
                        <li><a href="#">Documentación</a></li>
                        <li><a href="#">Centro de Ayuda</a></li>
                        <li><a href="#">Contacto</a></li>
                    </ul>
                </div>
                <div class="footer-section">
                    <h4>Legal</h4>
                    <ul>
                        <li><a href="#">Privacidad</a></li>
                        <li><a href="#">Términos</a></li>
                        <li><a href="#">Seguridad</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; 2025 SoporteNow. Todos los derechos reservados.</p>
            </div>
        </div>
    </footer>

    <script>
        // Mobile menu toggle
        const hamburger = document.getElementById('hamburger');
        const navMenu = document.getElementById('navMenu');

        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            navMenu.classList.toggle('active');
        });

        // Close menu when clicking a link
        document.querySelectorAll('.nav-link').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navMenu.classList.remove('active');
            });
        });

        // Smooth scrolling
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        });

        // Navbar scroll effect
        window.addEventListener('scroll', () => {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.classList.add('scrolled');
            } else {
                navbar.classList.remove('scrolled');
            }
        });

        // Intersection Observer for animations
        const observerOptions = {
            threshold: 0.1,
            rootMargin: '0px 0px -50px 0px'
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-in');
                }
            });
        }, observerOptions);

        document.querySelectorAll('.feature-card, .pricing-card, .benefit-item').forEach(el => {
            observer.observe(el);
        });
    </script>
</body>
</html>