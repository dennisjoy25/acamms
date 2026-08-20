/* ============================================================================
   ACAMMS - Visitor Registration Form
   ============================================================================ */

let currentStep = 1;
const totalSteps = 3;
let formData = {};
let correctionTimer = null;

document.addEventListener('DOMContentLoaded', () => {
    initializeForm();
    setupFormValidation();
});

function initializeForm() {
    const form = document.getElementById('visitor-form');
    if (form) {
        form.addEventListener('submit', submitVisitorForm);
    }
    
    // Set today's date as minimum
    const visitDateInput = document.getElementById('visit_date');
    if (visitDateInput) {
        const today = new Date().toISOString().split('T')[0];
        visitDateInput.min = today;
        visitDateInput.value = today;
    }
}

function setupFormValidation() {
    const inputs = document.querySelectorAll('.form-group input, .form-group select, .form-group textarea');
    
    inputs.forEach(input => {
        input.addEventListener('blur', validateField);
        input.addEventListener('change', validateField);
    });
}

function validateField(event) {
    const field = event.target;
    const fieldName = field.name;
    const fieldValue = field.value.trim();
    const formGroup = field.closest('.form-group');
    const errorMsg = formGroup.querySelector('.error-msg');
    
    if (!errorMsg) return;
    
    let isValid = true;
    let errorText = '';
    
    // Skip validation for optional fields that are empty
    if (fieldValue === '' && !field.hasAttribute('required')) {
        formGroup.classList.remove('error');
        errorMsg.textContent = '';
        return;
    }
    
    // Required field validation
    if (field.hasAttribute('required') && !fieldValue) {
        isValid = false;
        errorText = 'This field is required';
    }
    
    // Email validation
    if (fieldName === 'email' && fieldValue && !validateEmail(fieldValue)) {
        isValid = false;
        errorText = 'Please enter a valid email address';
    }
    
    // Phone validation
    if (fieldName === 'phone' && fieldValue) {
        if (!validatePhone(fieldValue)) {
            isValid = false;
            errorText = 'Please enter a valid phone number';
        }
    }
    
    // Name validation
    if (fieldName === 'full_name' && fieldValue) {
        if (fieldValue.length < 2) {
            isValid = false;
            errorText = 'Name must be at least 2 characters';
        }
        if (!/^[a-zA-Z\s\-\']+$/.test(fieldValue)) {
            isValid = false;
            errorText = 'Name can only contain letters, spaces, hyphens, and apostrophes';
        }
    }
    
    // Company validation
    if (fieldName === 'company' && fieldValue && fieldValue.length < 2) {
        isValid = false;
        errorText = 'Company name must be at least 2 characters';
    }
    
    // Update UI
    if (isValid) {
        formGroup.classList.remove('error');
        errorMsg.textContent = '';
    } else {
        formGroup.classList.add('error');
        errorMsg.textContent = errorText;
    }
    
    return isValid;
}

function validateStep(step) {
    const stepElement = document.querySelector(`.form-step[data-step="${step}"]`);
    if (!stepElement) return true;
    
    const requiredFields = stepElement.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!validateField({ target: field })) {
            isValid = false;
        }
    });
    
    return isValid;
}

function nextStep() {
    if (validateStep(currentStep)) {
        saveStepData(currentStep);
        
        if (currentStep < totalSteps) {
            currentStep++;
            updateSteps();
            updateFormSummary();
        }
    }
}

function previousStep() {
    if (currentStep > 1) {
        saveStepData(currentStep);
        currentStep--;
        updateSteps();
    }
}

function updateSteps() {
    // Hide all steps
    document.querySelectorAll('.form-step').forEach(step => {
        step.classList.remove('active');
    });
    
    // Show current step
    document.querySelector(`.form-step[data-step="${currentStep}"]`).classList.add('active');
    
    // Update step indicators
    document.querySelectorAll('.step').forEach((step, index) => {
        const stepNum = index + 1;
        if (stepNum < currentStep) {
            step.classList.add('active');
        } else if (stepNum === currentStep) {
            step.classList.add('active');
        } else {
            step.classList.remove('active');
        }
    });
    
    // Scroll to top
    document.querySelector('.form-wrapper').scrollIntoView({ behavior: 'smooth' });
}

function saveStepData(step) {
    const stepElement = document.querySelector(`.form-step[data-step="${step}"]`);
    const inputs = stepElement.querySelectorAll('input, select, textarea');
    
    inputs.forEach(input => {
        if (input.type === 'checkbox') {
            formData[input.name] = input.checked;
        } else {
            formData[input.name] = input.value;
        }
    });
}

function updateFormSummary() {
    const summaryDiv = document.getElementById('form-summary');
    if (!summaryDiv) return;
    
    const summary = `
        <div class="summary-row">
            <strong>Name:</strong> ${formData.full_name || '-'}
        </div>
        <div class="summary-row">
            <strong>Phone:</strong> ${formData.phone || '-'}
        </div>
        <div class="summary-row">
            <strong>Email:</strong> ${formData.email || '-'}
        </div>
        <div class="summary-row">
            <strong>Company:</strong> ${formData.company || '-'}
        </div>
        <div class="summary-row">
            <strong>Purpose:</strong> ${formData.purpose || '-'}
        </div>
        <div class="summary-row">
            <strong>Date:</strong> ${formData.visit_date || '-'}
        </div>
        <div class="summary-row">
            <strong>Expected Duration:</strong> ${formData.expected_duration ? formData.expected_duration + ' minutes' : 'Not specified'}
        </div>
    `;
    
    summaryDiv.innerHTML = summary;
}

async function submitVisitorForm(event) {
    event.preventDefault();
    
    if (!validateStep(currentStep)) {
        showError('Please fill all required fields');
        return;
    }
    
    // Validate declaration checkbox
    const declarationCheckbox = document.getElementById('declaration');
    if (!declarationCheckbox || !declarationCheckbox.checked) {
        showError('You must accept the terms and conditions');
        return;
    }
    
    // Save final step data
    saveStepData(currentStep);
    
    // Show loading
    const submitBtn = document.getElementById('submit-btn');
    const loading = document.getElementById('loading');
    submitBtn.disabled = true;
    loading.classList.remove('hidden');
    
    try {
        // Submit to API
        const response = await apiCall('submit-visitor.php', 'POST', formData);
        
        if (response && response.success) {
            // Hide form, show success message
            document.getElementById('visitor-form').style.display = 'none';
            showSuccessMessage(response.data);
        } else {
            showError(response?.message || 'Registration failed. Please try again.');
        }
    } catch (error) {
        console.error('Submission error:', error);
        showError('An error occurred. Please try again.');
    } finally {
        submitBtn.disabled = false;
        loading.classList.add('hidden');
    }
}

function showSuccessMessage(data) {
    const successDiv = document.getElementById('success-message');
    if (!successDiv) return;
    
    // Update reference number
    const refNumber = document.getElementById('ref-number');
    if (refNumber) refNumber.textContent = data.reference_number;
    
    // Display QR code
    const qrContainer = document.getElementById('qr-code-container');
    if (qrContainer && data.qr_code) {
        qrContainer.innerHTML = data.qr_code;
    }
    
    // Update visitor info
    document.getElementById('success-name').textContent = data.full_name;
    document.getElementById('success-company').textContent = data.company;
    document.getElementById('success-purpose').textContent = data.purpose;
    document.getElementById('success-time').textContent = new Date(data.arrival_time).toLocaleTimeString();
    
    // Show success message
    successDiv.classList.remove('hidden');
    
    // Start correction timer
    startCorrectionTimer(data.correction_window_expires);
    
    // Scroll to success message
    successDiv.scrollIntoView({ behavior: 'smooth' });
}

function startCorrectionTimer(expiresAt) {
    const timerDiv = document.getElementById('correction-timer');
    if (!timerDiv) return;
    
    const updateTimer = () => {
        const now = new Date().getTime();
        const expireTime = new Date(expiresAt).getTime();
        const remaining = expireTime - now;
        
        if (remaining <= 0) {
            timerDiv.textContent = 'Correction window closed';
            clearInterval(correctionTimer);
            return;
        }
        
        const seconds = Math.floor((remaining % 60000) / 1000);
        const minutes = Math.floor(remaining / 60000);
        
        timerDiv.textContent = `Time remaining: ${minutes}:${seconds.toString().padStart(2, '0')}`;
    };
    
    updateTimer();
    correctionTimer = setInterval(updateTimer, 1000);
}

function copyReference() {
    const reference = document.getElementById('ref-number').textContent;
    copyToClipboard(reference);
}

// ============================================================================
// Additional Styles for Summary
// ============================================================================

const style = document.createElement('style');
style.textContent = `
    .summary-content {
        text-align: left;
        background-color: var(--gray-lighter);
        padding: 1rem;
        border-radius: var(--border-radius);
        margin-bottom: 1rem;
    }
    
    .summary-row {
        display: flex;
        justify-content: space-between;
        padding: 0.5rem 0;
        border-bottom: 1px solid var(--gray-light);
    }
    
    .summary-row:last-child {
        border-bottom: none;
    }
    
    .summary-row strong {
        color: var(--primary);
        min-width: 150px;
    }
`;
document.head.appendChild(style);