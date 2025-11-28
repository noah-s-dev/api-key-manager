/**
 * API Key Manager CMS - Main JavaScript
 */

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

/**
 * Initialize application
 */
function initializeApp() {
    // Initialize tooltips
    initializeTooltips();
    
    // Initialize form enhancements
    initializeFormEnhancements();
    
    // Initialize copy functionality
    initializeCopyButtons();
    
    // Initialize confirmation dialogs
    initializeConfirmations();
    
    // Initialize auto-refresh for logs
    initializeAutoRefresh();
    
    // Initialize responsive tables
    initializeResponsiveTables();
}

/**
 * Initialize tooltips
 */
function initializeTooltips() {
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    
    tooltipElements.forEach(element => {
        element.addEventListener('mouseenter', showTooltip);
        element.addEventListener('mouseleave', hideTooltip);
    });
}

/**
 * Show tooltip
 */
function showTooltip(event) {
    const element = event.target;
    const text = element.getAttribute('data-tooltip');
    
    const tooltip = document.createElement('div');
    tooltip.className = 'tooltip';
    tooltip.textContent = text;
    tooltip.style.cssText = `
        position: absolute;
        background: var(--gray-900);
        color: var(--white);
        padding: var(--spacing-2) var(--spacing-3);
        border-radius: var(--radius-md);
        font-size: var(--font-size-sm);
        z-index: 1000;
        pointer-events: none;
        white-space: nowrap;
        box-shadow: var(--shadow-lg);
    `;
    
    document.body.appendChild(tooltip);
    
    const rect = element.getBoundingClientRect();
    const tooltipRect = tooltip.getBoundingClientRect();
    
    tooltip.style.left = (rect.left + rect.width / 2 - tooltipRect.width / 2) + 'px';
    tooltip.style.top = (rect.top - tooltipRect.height - 8) + 'px';
    
    element._tooltip = tooltip;
}

/**
 * Hide tooltip
 */
function hideTooltip(event) {
    const element = event.target;
    if (element._tooltip) {
        document.body.removeChild(element._tooltip);
        delete element._tooltip;
    }
}

/**
 * Initialize form enhancements
 */
function initializeFormEnhancements() {
    // Auto-resize textareas
    const textareas = document.querySelectorAll('textarea');
    textareas.forEach(textarea => {
        textarea.addEventListener('input', autoResizeTextarea);
        autoResizeTextarea({ target: textarea });
    });
    
    // Form validation
    const forms = document.querySelectorAll('form[data-validate]');
    forms.forEach(form => {
        form.addEventListener('submit', validateForm);
    });
    
    // Real-time validation
    const inputs = document.querySelectorAll('input[data-validate], select[data-validate]');
    inputs.forEach(input => {
        input.addEventListener('blur', validateField);
        input.addEventListener('input', clearFieldError);
    });
}

/**
 * Auto-resize textarea
 */
function autoResizeTextarea(event) {
    const textarea = event.target;
    textarea.style.height = 'auto';
    textarea.style.height = textarea.scrollHeight + 'px';
}

/**
 * Validate form
 */
function validateForm(event) {
    const form = event.target;
    let isValid = true;
    
    // Clear previous errors
    clearFormErrors(form);
    
    // Validate required fields
    const requiredFields = form.querySelectorAll('[required]');
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'This field is required');
            isValid = false;
        }
    });
    
    // Validate email fields
    const emailFields = form.querySelectorAll('input[type="email"]');
    emailFields.forEach(field => {
        if (field.value && !isValidEmail(field.value)) {
            showFieldError(field, 'Please enter a valid email address');
            isValid = false;
        }
    });
    
    // Validate password fields
    const passwordFields = form.querySelectorAll('input[type="password"][data-validate="password"]');
    passwordFields.forEach(field => {
        if (field.value && !isValidPassword(field.value)) {
            showFieldError(field, 'Password must be at least 8 characters with uppercase, lowercase, number, and special character');
            isValid = false;
        }
    });
    
    if (!isValid) {
        event.preventDefault();
        
        // Focus first error field
        const firstError = form.querySelector('.form-error');
        if (firstError) {
            const field = firstError.previousElementSibling;
            if (field) field.focus();
        }
    }
}

/**
 * Validate individual field
 */
function validateField(event) {
    const field = event.target;
    clearFieldError(field);
    
    if (field.hasAttribute('required') && !field.value.trim()) {
        showFieldError(field, 'This field is required');
        return;
    }
    
    if (field.type === 'email' && field.value && !isValidEmail(field.value)) {
        showFieldError(field, 'Please enter a valid email address');
        return;
    }
    
    if (field.type === 'password' && field.hasAttribute('data-validate') && field.value && !isValidPassword(field.value)) {
        showFieldError(field, 'Password must be at least 8 characters with uppercase, lowercase, number, and special character');
        return;
    }
}

/**
 * Show field error
 */
function showFieldError(field, message) {
    field.classList.add('error');
    
    let errorElement = field.parentNode.querySelector('.form-error');
    if (!errorElement) {
        errorElement = document.createElement('div');
        errorElement.className = 'form-error';
        field.parentNode.appendChild(errorElement);
    }
    
    errorElement.textContent = message;
}

/**
 * Clear field error
 */
function clearFieldError(field) {
    field.classList.remove('error');
    
    const errorElement = field.parentNode.querySelector('.form-error');
    if (errorElement) {
        errorElement.remove();
    }
}

/**
 * Clear all form errors
 */
function clearFormErrors(form) {
    const errorElements = form.querySelectorAll('.form-error');
    errorElements.forEach(element => element.remove());
    
    const errorFields = form.querySelectorAll('.error');
    errorFields.forEach(field => field.classList.remove('error'));
}

/**
 * Initialize copy buttons
 */
function initializeCopyButtons() {
    const copyButtons = document.querySelectorAll('[data-copy]');
    
    copyButtons.forEach(button => {
        button.addEventListener('click', function() {
            const targetId = this.getAttribute('data-copy');
            const targetElement = document.getElementById(targetId);
            
            if (targetElement) {
                copyToClipboard(targetElement.value || targetElement.textContent);
                showCopyFeedback(this);
            }
        });
    });
}

/**
 * Copy text to clipboard
 */
function copyToClipboard(text) {
    if (navigator.clipboard) {
        navigator.clipboard.writeText(text);
    } else {
        // Fallback for older browsers
        const textArea = document.createElement('textarea');
        textArea.value = text;
        document.body.appendChild(textArea);
        textArea.select();
        document.execCommand('copy');
        document.body.removeChild(textArea);
    }
}

/**
 * Show copy feedback
 */
function showCopyFeedback(button) {
    const originalText = button.textContent;
    const originalClass = button.className;
    
    button.textContent = 'Copied!';
    button.classList.add('btn-success');
    
    setTimeout(() => {
        button.textContent = originalText;
        button.className = originalClass;
    }, 2000);
}

/**
 * Initialize confirmation dialogs
 */
function initializeConfirmations() {
    const confirmButtons = document.querySelectorAll('[data-confirm]');
    
    confirmButtons.forEach(button => {
        button.addEventListener('click', function(event) {
            const message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                event.preventDefault();
            }
        });
    });
}

/**
 * Initialize auto-refresh
 */
function initializeAutoRefresh() {
    const autoRefreshElements = document.querySelectorAll('[data-auto-refresh]');
    
    autoRefreshElements.forEach(element => {
        const interval = parseInt(element.getAttribute('data-auto-refresh')) * 1000;
        if (interval > 0) {
            setInterval(() => {
                refreshElement(element);
            }, interval);
        }
    });
}

/**
 * Refresh element content
 */
function refreshElement(element) {
    const url = element.getAttribute('data-refresh-url') || window.location.href;
    
    fetch(url)
        .then(response => response.text())
        .then(html => {
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');
            const newElement = doc.querySelector(`[data-auto-refresh="${element.getAttribute('data-auto-refresh')}"]`);
            
            if (newElement) {
                element.innerHTML = newElement.innerHTML;
            }
        })
        .catch(error => {
            console.error('Auto-refresh failed:', error);
        });
}

/**
 * Initialize responsive tables
 */
function initializeResponsiveTables() {
    const tables = document.querySelectorAll('.table');
    
    tables.forEach(table => {
        makeTableResponsive(table);
    });
    
    // Re-initialize on window resize
    window.addEventListener('resize', debounce(() => {
        tables.forEach(table => {
            makeTableResponsive(table);
        });
    }, 250));
}

/**
 * Make table responsive
 */
function makeTableResponsive(table) {
    const container = table.closest('.table-container');
    if (!container) return;
    
    if (window.innerWidth < 768) {
        // Mobile view - convert to cards
        if (!table.classList.contains('table-mobile')) {
            convertTableToCards(table);
        }
    } else {
        // Desktop view - restore table
        if (table.classList.contains('table-mobile')) {
            restoreTableFromCards(table);
        }
    }
}

/**
 * Convert table to mobile cards
 */
function convertTableToCards(table) {
    const headers = Array.from(table.querySelectorAll('th')).map(th => th.textContent);
    const rows = Array.from(table.querySelectorAll('tbody tr'));
    
    table.classList.add('table-mobile');
    table.style.display = 'none';
    
    const cardsContainer = document.createElement('div');
    cardsContainer.className = 'table-cards';
    
    rows.forEach(row => {
        const cells = Array.from(row.querySelectorAll('td'));
        const card = document.createElement('div');
        card.className = 'table-card';
        
        cells.forEach((cell, index) => {
            if (headers[index]) {
                const item = document.createElement('div');
                item.className = 'table-card-item';
                item.innerHTML = `
                    <div class="table-card-label">${headers[index]}</div>
                    <div class="table-card-value">${cell.innerHTML}</div>
                `;
                card.appendChild(item);
            }
        });
        
        cardsContainer.appendChild(card);
    });
    
    table.parentNode.insertBefore(cardsContainer, table.nextSibling);
}

/**
 * Restore table from mobile cards
 */
function restoreTableFromCards(table) {
    table.classList.remove('table-mobile');
    table.style.display = '';
    
    const cardsContainer = table.parentNode.querySelector('.table-cards');
    if (cardsContainer) {
        cardsContainer.remove();
    }
}

/**
 * Utility functions
 */

/**
 * Validate email address
 */
function isValidEmail(email) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    return emailRegex.test(email);
}

/**
 * Validate password strength
 */
function isValidPassword(password) {
    return password.length >= 8 &&
           /[A-Z]/.test(password) &&
           /[a-z]/.test(password) &&
           /[0-9]/.test(password) &&
           /[^A-Za-z0-9]/.test(password);
}

/**
 * Debounce function
 */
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

/**
 * Format number with commas
 */
function formatNumber(num) {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}

/**
 * Format bytes to human readable
 */
function formatBytes(bytes, decimals = 2) {
    if (bytes === 0) return '0 Bytes';
    
    const k = 1024;
    const dm = decimals < 0 ? 0 : decimals;
    const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB'];
    
    const i = Math.floor(Math.log(bytes) / Math.log(k));
    
    return parseFloat((bytes / Math.pow(k, i)).toFixed(dm)) + ' ' + sizes[i];
}

/**
 * Show notification
 */
function showNotification(message, type = 'info', duration = 5000) {
    const notification = document.createElement('div');
    notification.className = `notification notification-${type}`;
    notification.innerHTML = `
        <div class="notification-content">
            <span class="notification-message">${message}</span>
            <button class="notification-close" onclick="this.parentNode.parentNode.remove()">×</button>
        </div>
    `;
    
    notification.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        background: var(--white);
        border: 1px solid var(--gray-200);
        border-radius: var(--radius-lg);
        box-shadow: var(--shadow-lg);
        padding: var(--spacing-4);
        z-index: 1000;
        max-width: 400px;
        animation: slideIn 0.3s ease-out;
    `;
    
    document.body.appendChild(notification);
    
    if (duration > 0) {
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, duration);
    }
}

// Add CSS for mobile table cards
const mobileTableCSS = `
.table-cards {
    display: grid;
    gap: var(--spacing-4);
}

.table-card {
    background: var(--white);
    border: 1px solid var(--gray-200);
    border-radius: var(--radius-lg);
    padding: var(--spacing-4);
}

.table-card-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: var(--spacing-2) 0;
    border-bottom: 1px solid var(--gray-100);
}

.table-card-item:last-child {
    border-bottom: none;
}

.table-card-label {
    font-weight: 500;
    color: var(--gray-700);
    font-size: var(--font-size-sm);
}

.table-card-value {
    text-align: right;
}

@keyframes slideIn {
    from {
        transform: translateX(100%);
        opacity: 0;
    }
    to {
        transform: translateX(0);
        opacity: 1;
    }
}

.notification-content {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: var(--spacing-3);
}

.notification-close {
    background: none;
    border: none;
    font-size: 18px;
    cursor: pointer;
    color: var(--gray-500);
    padding: 0;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-close:hover {
    color: var(--gray-700);
}

.form-input.error,
.form-select.error,
.form-textarea.error {
    border-color: var(--error-color);
    box-shadow: 0 0 0 3px rgb(239 68 68 / 0.1);
}
`;

// Inject mobile table CSS
const style = document.createElement('style');
style.textContent = mobileTableCSS;
document.head.appendChild(style);

