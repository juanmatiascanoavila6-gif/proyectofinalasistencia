// js/main.js - JavaScript principal del sistema

// Configuración global
const CONFIG = {
    SITE_NAME: 'Sistema de Asistencias - Campo Rosso',
    ANIMATION_DURATION: 300,
    TOAST_DURATION: 3000
};

// Inicialización cuando el DOM está listo
document.addEventListener('DOMContentLoaded', function() {
    initializeSystem();
});

// Inicializar sistema
function initializeSystem() {
    // Aplicar animaciones de entrada
    animateElements();
    
    // Configurar tooltips de Bootstrap
    initializeTooltips();
    
    // Configurar alertas auto-dismiss
    initializeAlerts();
    
    // Configurar validaciones de formularios
    initializeFormValidations();
    
    console.log('Sistema inicializado correctamente');
}

// Animaciones de entrada
function animateElements() {
    const elements = document.querySelectorAll('.modern-card, .stats-card, .table-custom');
    
    elements.forEach((element, index) => {
        element.style.opacity = '0';
        element.style.transform = 'translateY(20px)';
        
        setTimeout(() => {
            element.style.transition = 'all 0.6s ease';
            element.style.opacity = '1';
            element.style.transform = 'translateY(0)';
        }, index * 100);
    });
}

// Inicializar tooltips
function initializeTooltips() {
    const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

// Inicializar alertas auto-dismiss
function initializeAlerts() {
    const alerts = document.querySelectorAll('.alert');
    
    alerts.forEach(alert => {
        if (alert.classList.contains('auto-dismiss')) {
            setTimeout(() => {
                const bsAlert = new bootstrap.Alert(alert);
                bsAlert.close();
            }, CONFIG.TOAST_DURATION);
        }
    });
}

// Validaciones de formularios
function initializeFormValidations() {
    const forms = document.querySelectorAll('.needs-validation');
    
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });
}

// Funciones utilitarias

// Mostrar loading en botón
function showButtonLoading(button, loadingText = 'Procesando...') {
    const originalText = button.innerHTML;
    const originalDisabled = button.disabled;
    
    button.innerHTML = `<span class="spinner-border spinner-border-sm me-2"></span>${loadingText}`;
    button.disabled = true;
    
    return function() {
        button.innerHTML = originalText;
        button.disabled = originalDisabled;
    };
}

// Mostrar toast notification
function showToast(message, type = 'info', duration = CONFIG.TOAST_DURATION) {
    const toastContainer = getOrCreateToastContainer();
    
    const toastId = 'toast_' + Date.now();
    const iconClass = getToastIcon(type);
    const bgClass = getToastBgClass(type);
    
    const toastHTML = `
        <div id="${toastId}" class="toast" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="toast-header ${bgClass} text-white">
                <i class="${iconClass} me-2"></i>
                <strong class="me-auto">Notificación</strong>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="toast"></button>
            </div>
            <div class="toast-body">
                ${message}
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHTML);
    
    const toastElement = document.getElementById(toastId);
    const toast = new bootstrap.Toast(toastElement, { delay: duration });
    
    toast.show();
    
    // Limpiar después de que se oculte
    toastElement.addEventListener('hidden.bs.toast', () => {
        toastElement.remove();
    });
}

// Obtener o crear contenedor de toasts
function getOrCreateToastContainer() {
    let container = document.getElementById('toast-container');
    
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        container.className = 'toast-container position-fixed top-0 end-0 p-3';
        container.style.zIndex = '9999';
        document.body.appendChild(container);
    }
    
    return container;
}

// Obtener icono para toast
function getToastIcon(type) {
    const icons = {
        success: 'bi bi-check-circle-fill',
        error: 'bi bi-x-circle-fill',
        warning: 'bi bi-exclamation-triangle-fill',
        info: 'bi bi-info-circle-fill'
    };
    return icons[type] || icons.info;
}

// Obtener clase de fondo para toast
function getToastBgClass(type) {
    const classes = {
        success: 'bg-success',
        error: 'bg-danger',
        warning: 'bg-warning',
        info: 'bg-primary'
    };
    return classes[type] || classes.info;
}

// Confirmar acción con SweetAlert
function confirmAction(title, text, confirmButtonText = 'Sí, continuar') {
    return Swal.fire({
        title: title,
        text: text,
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#007bff',
        cancelButtonColor: '#6c757d',
        confirmButtonText: confirmButtonText,
        cancelButtonText: 'Cancelar'
    });
}

// Petición AJAX genérica
async function makeAjaxRequest(url, data = {}, method = 'POST') {
    try {
        const options = {
            method: method,
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            }
        };
        
        if (method === 'POST') {
            const formData = new URLSearchParams();
            for (const [key, value] of Object.entries(data)) {
                formData.append(key, value);
            }
            options.body = formData;
        } else if (method === 'GET' && Object.keys(data).length > 0) {
            const params = new URLSearchParams(data);
            url += '?' + params.toString();
        }
        
        const response = await fetch(url, options);
        
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status}`);
        }
        
        const result = await response.json();
        return result;
        
    } catch (error) {
        console.error('Error en petición AJAX:', error);
        throw error;
    }
}

// Formatear fecha para mostrar
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('es-BO', {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric'
    });
}

// Formatear hora para mostrar
function formatTime(timeString) {
    if (!timeString) return '-';
    
    const [hours, minutes] = timeString.split(':');
    const date = new Date();
    date.setHours(parseInt(hours), parseInt(minutes), 0);
    
    return date.toLocaleTimeString('es-BO', {
        hour: '2-digit',
        minute: '2-digit'
    });
}

// Validar RUDE (debe tener 11 dígitos)
function validateRUDE(rude) {
    return /^\d{11}$/.test(rude);
}

// Validar carnet de identidad
function validateCarnet(carnet) {
    return /^[0-9A-Za-z]{6,12}$/.test(carnet);
}

// Generar username automático
function generateUsername(nombres, apellidos) {
    if (!nombres || !apellidos) return '';
    
    const primerNombre = nombres.split(' ')[0].toLowerCase();
    const primerApellido = apellidos.split(' ')[0].toLowerCase();
    
    // Remover acentos y caracteres especiales
    const username = (primerNombre + '.' + primerApellido)
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9.]/g, '');
    
    return username;
}

// Validar formato de imagen
function validateImageFile(file) {
    if (!file) return { valid: true };
    
    const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    const maxSize = 2 * 1024 * 1024; // 2MB
    
    if (!allowedTypes.includes(file.type)) {
        return {
            valid: false,
            message: 'Solo se permiten imágenes JPG, PNG o GIF'
        };
    }
    
    if (file.size > maxSize) {
        return {
            valid: false,
            message: 'La imagen no debe superar los 2MB'
        };
    }
    
    return { valid: true };
}

// Previsualizar imagen
function previewImage(input, previewElement) {
    if (input.files && input.files[0]) {
        const validation = validateImageFile(input.files[0]);
        
        if (!validation.valid) {
            showToast(validation.message, 'error');
            input.value = '';
            return;
        }
        
        const reader = new FileReader();
        
        reader.onload = function(e) {
            previewElement.src = e.target.result;
            previewElement.style.display = 'block';
        };
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Limpiar formulario
function clearForm(formElement) {
    if (formElement) {
        formElement.reset();
        formElement.classList.remove('was-validated');
        
        // Limpiar previsualizaciones de imagen
        const previews = formElement.querySelectorAll('.preview-image');
        previews.forEach(preview => {
            preview.style.display = 'none';
            preview.src = '';
        });
    }
}

// Configurar entrada numérica
function setupNumericInput(input) {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^0-9]/g, '');
    });
}

// Configurar entrada de texto (solo letras y espacios)
function setupTextInput(input) {
    input.addEventListener('input', function() {
        this.value = this.value.replace(/[^a-zA-ZáéíóúüñÁÉÍÓÚÜÑ\s]/g, '');
    });
}

// Smooth scroll a elemento
function scrollToElement(elementId, offset = 0) {
    const element = document.getElementById(elementId);
    if (element) {
        const elementPosition = element.getBoundingClientRect().top;
        const offsetPosition = elementPosition + window.pageYOffset - offset;

        window.scrollTo({
            top: offsetPosition,
            behavior: 'smooth'
        });
    }
}

// Copiar texto al portapapeles
async function copyToClipboard(text) {
    try {
        await navigator.clipboard.writeText(text);
        showToast('Texto copiado al portapapeles', 'success');
    } catch (err) {
        console.error('Error al copiar al portapapeles:', err);
        
        // Fallback para navegadores más antiguos
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.focus();
        textArea.select();
        
        try {
            document.execCommand('copy');
            showToast('Texto copiado al portapapeles', 'success');
        } catch (fallbackErr) {
            console.error('Fallback copy failed:', fallbackErr);
            showToast('No se pudo copiar el texto', 'error');
        }
        
        document.body.removeChild(textArea);
    }
}

// Debounce para búsquedas
function debounce(func, wait) {
    let timeout;
    return function executedFunction(...args) {
        const later = () => {
            clearTimeout(timeout);
            func(...args);
        };
        clearTimeout(timeout);
        timeout = setTimeout(later, wait);
    };
}

// Export para uso global
window.SystemUtils = {
    showButtonLoading,
    showToast,
    confirmAction,
    makeAjaxRequest,
    formatDate,
    formatTime,
    validateRUDE,
    validateCarnet,
    generateUsername,
    validateImageFile,
    previewImage,
    clearForm,
    setupNumericInput,
    setupTextInput,
    scrollToElement,
    copyToClipboard,
    debounce
};

console.log('Sistema de Asistencias Campo Rosso - JavaScript cargado correctamente');