<?php
// ayuda.php
require_once 'config.php';
requiereAutenticacion();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ayuda - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="css/styles.css">
    <style>
        .faq-section {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            margin-bottom: 20px;
        }
        .faq-item {
            border-bottom: 1px solid var(--border-color);
            padding: 20px 0;
        }
        .faq-item:last-child {
            border-bottom: none;
        }
        .faq-question {
            font-size: 18px;
            font-weight: 600;
            color: var(--secondary-color);
            margin-bottom: 10px;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .faq-answer {
            color: #666;
            line-height: 1.8;
            display: none;
            padding-left: 20px;
        }
        .faq-answer.active {
            display: block;
        }
        .faq-icon {
            transition: transform 0.3s;
        }
        .faq-icon.active {
            transform: rotate(180deg);
        }
        .help-card {
            background: linear-gradient(135deg, var(--primary-color), #2980b9);
            color: white;
            padding: 40px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }
        .help-card h1 {
            margin-bottom: 10px;
        }
        .quick-links {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        .quick-link-card {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: var(--shadow);
            text-align: center;
            transition: transform 0.3s;
            text-decoration: none;
            color: inherit;
        }
        .quick-link-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.15);
        }
        .quick-link-icon {
            font-size: 48px;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="container">
        <div class="help-card">
            <h1>Centro de Ayuda</h1>
            <p>Encuentra respuestas a las preguntas más frecuentes</p>
        </div>
        
        <!-- Enlaces rápidos -->
        <div class="quick-links">
            <?php if (!tieneRol('tecnico')): ?>
                <a href="nuevo_ticket.php" class="quick-link-card">
                    <div class="quick-link-icon">🎫</div>
                    <h3>Crear Ticket</h3>
                    <p>Reporta un nuevo problema</p>
                </a>
            <?php endif; ?>
            
            <a href="tickets.php" class="quick-link-card">
                <div class="quick-link-icon">📋</div>
                <h3>Mis Tickets</h3>
                <p>Ver todos tus tickets</p>
            </a>
            
            <?php if (tieneRol(['admin', 'tecnico'])): ?>
                <a href="solicitudes.php" class="quick-link-card">
                    <div class="quick-link-icon">📬</div>
                    <h3>Solicitudes</h3>
                    <p>Solicitudes de tickets</p>
                </a>
            <?php endif; ?>
            
            <a href="perfil.php" class="quick-link-card">
                <div class="quick-link-icon">👤</div>
                <h3>Mi Perfil</h3>
                <p>Actualizar información</p>
            </a>
            
            <a href="buscar.php" class="quick-link-card">
                <div class="quick-link-icon">🔍</div>
                <h3>Buscar</h3>
                <p>Encuentra tickets</p>
            </a>
        </div>
        
        <!-- Preguntas Frecuentes -->
        <div class="faq-section">
            <h2>Preguntas Frecuentes (FAQ)</h2>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Cómo creo un nuevo ticket?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <?php if (tieneRol('tecnico')): ?>
                        <p>Como técnico, no puedes crear tickets. Tu función es atender las solicitudes de tickets que los usuarios crean.</p>
                        <p>Revisa la sección de "Solicitudes" para ver los tickets pendientes de asignación.</p>
                    <?php else: ?>
                        <p>Para crear un nuevo ticket:</p>
                        <ol>
                            <li>Haz clic en el botón "Nuevo Ticket" en el menú principal</li>
                            <li>Completa el formulario con los detalles del problema</li>
                            <li>Selecciona la categoría y prioridad adecuada</li>
                            <li>Haz clic en "Crear Ticket"</li>
                        </ol>
                        <p>Se enviará una solicitud a todos los técnicos disponibles.</p>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Qué significan los estados de los tickets?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p><strong>Abierto:</strong> El ticket ha sido creado y está esperando ser asignado a un técnico.</p>
                    <p><strong>En Proceso:</strong> Un técnico está trabajando activamente en resolver el problema.</p>
                    <p><strong>Resuelto:</strong> El problema ha sido solucionado y está esperando confirmación.</p>
                    <p><strong>Cerrado:</strong> El ticket ha sido completado y archivado.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Cómo puedo ver el progreso de mi ticket?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Puedes ver el progreso de tus tickets de las siguientes formas:</p>
                    <ul>
                        <li>En el Dashboard verás un resumen de todos tus tickets</li>
                        <li>En la página "Tickets" verás una lista completa con sus estados</li>
                        <li>Haciendo clic en un ticket específico verás todos los detalles y comentarios</li>
                    </ul>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Qué son las prioridades y cómo las uso?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Las prioridades ayudan a los técnicos a gestionar mejor los tickets:</p>
                    <ul>
                        <li><strong>Baja:</strong> Problemas menores que no afectan el trabajo</li>
                        <li><strong>Media:</strong> Problemas que causan inconvenientes pero tienen soluciones alternativas</li>
                        <li><strong>Alta:</strong> Problemas que afectan significativamente el trabajo</li>
                        <li><strong>Urgente:</strong> Problemas críticos que bloquean completamente el trabajo</li>
                    </ul>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Puedo agregar comentarios a un ticket existente?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Sí, puedes agregar comentarios y respuestas en cualquier momento:</p>
                    <ol>
                        <li>Abre el ticket que deseas comentar</li>
                        <li>Desplázate hasta la sección de respuestas</li>
                        <li>Escribe tu comentario en el campo de texto</li>
                        <li>Haz clic en "Enviar Respuesta"</li>
                    </ol>
                    <p>Los técnicos verán tus comentarios y podrán responder.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Cómo cambio mi contraseña?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Para cambiar tu contraseña:</p>
                    <ol>
                        <li>Ve a tu perfil (menú superior derecho → Mi Perfil)</li>
                        <li>Busca la sección "Cambiar Contraseña"</li>
                        <li>Ingresa tu contraseña actual</li>
                        <li>Ingresa tu nueva contraseña dos veces</li>
                        <li>Haz clic en "Cambiar Contraseña"</li>
                    </ol>
                </div>
            </div>
            
            <?php if (tieneRol(['admin', 'tecnico'])): ?>
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Cómo funcionan las solicitudes de tickets?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Cuando un usuario crea un ticket, se envía una solicitud a todos los técnicos disponibles:</p>
                    <ol>
                        <li>Recibirás notificaciones de nuevas solicitudes en el menú "Solicitudes"</li>
                        <li>Puedes revisar los detalles del ticket antes de aceptarlo</li>
                        <li>El primer técnico que acepte la solicitud será asignado automáticamente</li>
                        <li>Una vez asignado, el ticket aparecerá en tu lista de tickets</li>
                        <li>Las demás solicitudes se cancelarán automáticamente</li>
                    </ol>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Cómo asigno un ticket a un técnico? (Solo Admin/Técnico)
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <?php if (tieneRol('admin')): ?>
                        <p>Como administrador, puedes asignar o reasignar tickets manualmente:</p>
                        <ol>
                            <li>Abre el ticket que deseas asignar</li>
                            <li>En el panel lateral, haz clic en "Asignar Técnico"</li>
                            <li>Selecciona el técnico de la lista</li>
                            <li>El ticket se asignará automáticamente</li>
                        </ol>
                    <?php else: ?>
                        <p>Como técnico, los tickets se asignan aceptando solicitudes:</p>
                        <ol>
                            <li>Ve a la sección "Solicitudes"</li>
                            <li>Revisa las solicitudes pendientes</li>
                            <li>Haz clic en "Aceptar Solicitud" en el ticket que deseas atender</li>
                            <li>El ticket se te asignará automáticamente</li>
                        </ol>
                    <?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="faq-item">
                <div class="faq-question" onclick="toggleFAQ(this)">
                    ¿Qué hago si mi problema no se resuelve?
                    <span class="faq-icon">▼</span>
                </div>
                <div class="faq-answer">
                    <p>Si tu problema no se está resolviendo adecuadamente:</p>
                    <ul>
                        <li>Agrega más detalles al ticket con comentarios adicionales</li>
                        <li>Aumenta la prioridad si es necesario (contacta a un administrador)</li>
                        <li>Si el ticket está cerrado pero el problema persiste, crea un nuevo ticket haciendo referencia al anterior</li>
                    </ul>
                </div>
            </div>
        </div>
        
        <!-- Contacto -->
        <div class="section text-center">
            <h2>¿Necesitas más ayuda?</h2>
            <?php if (tieneRol('tecnico')): ?>
                <p style="color: #666; margin: 20px 0;">Si tienes dudas sobre el sistema, contacta con el administrador.</p>
            <?php else: ?>
                <p style="color: #666; margin: 20px 0;">Si no encontraste respuesta a tu pregunta, no dudes en crear un ticket.</p>
                <a href="nuevo_ticket.php" class="btn btn-primary">Crear Ticket de Soporte</a>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="js/main.js"></script>
    <script>
        function toggleFAQ(element) {
            const answer = element.nextElementSibling;
            const icon = element.querySelector('.faq-icon');
            
            // Cerrar todas las demás respuestas
            document.querySelectorAll('.faq-answer').forEach(a => {
                if (a !== answer) {
                    a.classList.remove('active');
                }
            });
            document.querySelectorAll('.faq-icon').forEach(i => {
                if (i !== icon) {
                    i.classList.remove('active');
                }
            });
            
            // Toggle la respuesta actual
            answer.classList.toggle('active');
            icon.classList.toggle('active');
        }
    </script>
</body>
</html>