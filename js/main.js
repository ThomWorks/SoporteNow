// js/main.js - SoporteNow

// Toggle user menu
function toggleUserMenu() {
    const dropdown = document.getElementById('userDropdown');
    if (dropdown) {
        dropdown.classList.toggle('active');
    }
}

// Close user menu when clicking outside
document.addEventListener('click', function(event) {
    const userMenu = document.querySelector('.user-menu');
    const dropdown = document.getElementById('userDropdown');
    
    if (userMenu && dropdown && !userMenu.contains(event.target)) {
        dropdown.classList.remove('active');
    }
});

// Confirmación antes de eliminar
function confirmarEliminacion(mensaje) {
    return confirm(mensaje || '¿Estás seguro de que deseas eliminar este elemento?');
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        }, 5000);
    });
});

// Validación de formularios
function validarFormulario(formId) {
    const form = document.getElementById(formId);
    if (!form) return true;
    
    const inputs = form.querySelectorAll('input[required], textarea[required], select[required]');
    let valido = true;
    
    inputs.forEach(input => {
        if (!input.value.trim()) {
            input.style.borderColor = 'red';
            valido = false;
        } else {
            input.style.borderColor = '';
        }
    });
    
    return valido;
}

// Búsqueda en tiempo real
function buscarEnTabla(inputId, tablaId) {
    const input = document.getElementById(inputId);
    const tabla = document.getElementById(tablaId);
    
    if (!input || !tabla) return;
    
    input.addEventListener('keyup', function() {
        const filtro = this.value.toLowerCase();
        const filas = tabla.getElementsByTagName('tr');
        
        for (let i = 1; i < filas.length; i++) {
            const fila = filas[i];
            const texto = fila.textContent.toLowerCase();
            
            if (texto.includes(filtro)) {
                fila.style.display = '';
            } else {
                fila.style.display = 'none';
            }
        }
    });
}

// Contador de caracteres
function contarCaracteres(textareaId, contadorId, max) {
    const textarea = document.getElementById(textareaId);
    const contador = document.getElementById(contadorId);
    
    if (!textarea || !contador) return;
    
    textarea.addEventListener('input', function() {
        const longitud = this.value.length;
        contador.textContent = `${longitud}/${max} caracteres`;
        
        if (longitud > max) {
            contador.style.color = 'red';
            this.value = this.value.substring(0, max);
        } else {
            contador.style.color = '';
        }
    });
}

// Filtrar tickets por estado
function filtrarPorEstado(estado) {
    const tickets = document.querySelectorAll('.ticket-item');
    
    tickets.forEach(ticket => {
        if (estado === 'todos') {
            ticket.style.display = '';
        } else {
            const badge = ticket.querySelector('.badge-' + estado);
            if (badge) {
                ticket.style.display = '';
            } else {
                ticket.style.display = 'none';
            }
        }
    });
}

// Formato de fechas relativas
function formatearFechaRelativa(fecha) {
    const ahora = new Date();
    const fechaObj = new Date(fecha);
    const diferencia = Math.floor((ahora - fechaObj) / 1000);
    
    if (diferencia < 60) {
        return 'Hace unos segundos';
    } else if (diferencia < 3600) {
        const minutos = Math.floor(diferencia / 60);
        return `Hace ${minutos} minuto${minutos > 1 ? 's' : ''}`;
    } else if (diferencia < 86400) {
        const horas = Math.floor(diferencia / 3600);
        return `Hace ${horas} hora${horas > 1 ? 's' : ''}`;
    } else if (diferencia < 604800) {
        const dias = Math.floor(diferencia / 86400);
        return `Hace ${dias} día${dias > 1 ? 's' : ''}`;
    } else {
        return fechaObj.toLocaleDateString('es-AR');
    }
}

// Aplicar fechas relativas a elementos con clase 'fecha-relativa'
document.addEventListener('DOMContentLoaded', function() {
    const elementos = document.querySelectorAll('.fecha-relativa');
    elementos.forEach(elemento => {
        const fecha = elemento.getAttribute('data-fecha');
        if (fecha) {
            elemento.textContent = formatearFechaRelativa(fecha);
        }
    });
});

// Actualizar estado del ticket con AJAX
function actualizarEstadoTicket(ticketId, nuevoEstado) {
    fetch('api/actualizar_ticket.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            ticket_id: ticketId,
            estado: nuevoEstado
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert('Error al actualizar el ticket');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error al actualizar el ticket');
    });
}

// Preview de archivos antes de subir
function previewArchivo(input) {
    const archivo = input.files[0];
    if (archivo) {
        const reader = new FileReader();
        const preview = document.getElementById('preview-archivo');
        
        reader.onload = function(e) {
            if (archivo.type.startsWith('image/')) {
                preview.innerHTML = `<img src="${e.target.result}" style="max-width: 200px; max-height: 200px;">`;
            } else {
                preview.innerHTML = `<p>Archivo seleccionado: ${archivo.name}</p>`;
            }
        };
        
        reader.readAsDataURL(archivo);
    }
}

// Notificaciones en pantalla
function mostrarNotificacion(mensaje, tipo = 'info') {
    const notificacion = document.createElement('div');
    notificacion.className = `alert alert-${tipo}`;
    notificacion.style.position = 'fixed';
    notificacion.style.top = '20px';
    notificacion.style.right = '20px';
    notificacion.style.zIndex = '9999';
    notificacion.style.minWidth = '300px';
    notificacion.textContent = mensaje;
    
    document.body.appendChild(notificacion);
    
    setTimeout(() => {
        notificacion.style.transition = 'opacity 0.5s';
        notificacion.style.opacity = '0';
        setTimeout(() => notificacion.remove(), 500);
    }, 3000);
}

// Copiar al portapapeles
function copiarAlPortapapeles(texto) {
    navigator.clipboard.writeText(texto).then(() => {
        mostrarNotificacion('Copiado al portapapeles', 'success');
    }).catch(err => {
        console.error('Error al copiar:', err);
        mostrarNotificacion('Error al copiar', 'error');
    });
}

// Exportar tabla a CSV
function exportarACSV(tablaId, nombreArchivo) {
    const tabla = document.getElementById(tablaId);
    if (!tabla) return;
    
    let csv = [];
    const filas = tabla.querySelectorAll('tr');
    
    filas.forEach(fila => {
        const cols = fila.querySelectorAll('td, th');
        const csvRow = [];
        cols.forEach(col => {
            csvRow.push('"' + col.textContent.replace(/"/g, '""') + '"');
        });
        csv.push(csvRow.join(','));
    });
    
    const csvString = csv.join('\n');
    const blob = new Blob([csvString], { type: 'text/csv' });
    const url = window.URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.setAttribute('hidden', '');
    a.setAttribute('href', url);
    a.setAttribute('download', nombreArchivo || 'export.csv');
    document.body.appendChild(a);
    a.click();
    document.body.removeChild(a);
}

console.log('SoporteNow - Sistema de Soporte Técnico cargado correctamente');