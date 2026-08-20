// Review Page JavaScript - Star Rating & Feedback Submission

document.addEventListener('DOMContentLoaded', function() {
    initializeReviewForm();
    setupStarRatings();
    setupCharacterCounter();
});

// Initialize review form
function initializeReviewForm() {
    const form = document.getElementById('review-form');
    if (form) {
        form.addEventListener('submit', submitReviewForm);
    }
}

// Setup star rating interactions
function setupStarRatings() {
    const ratingGroups = [
        'overall-rating',
        'facilities-rating',
        'safety-rating',
        'staff-rating',
        'process-rating',
        'communication-rating'
    ];

    ratingGroups.forEach(groupId => {
        const ratingGroup = document.getElementById(groupId);
        if (!ratingGroup) return;

        const stars = ratingGroup.querySelectorAll('.star');
        const hiddenInput = document.getElementById('rating-' + groupId.replace('-rating', ''));

        stars.forEach(star => {
            // Hover effect
            star.addEventListener('mouseover', function() {
                const value = this.dataset.value;
                highlightStars(stars, value);
            });

            // Click to select
            star.addEventListener('click', function() {
                const value = this.dataset.value;
                hiddenInput.value = value;
                highlightStars(stars, value);
            });
        });

        // Remove hover effect when leaving
        ratingGroup.addEventListener('mouseleave', function() {
            const selectedValue = hiddenInput.value;
            if (selectedValue) {
                highlightStars(stars, selectedValue);
            } else {
                stars.forEach(s => s.classList.remove('active'));
            }
        });
    });
}

// Highlight stars up to selected value
function highlightStars(stars, value) {
    stars.forEach((star, index) => {
        if (index < value) {
            star.classList.add('active');
        } else {
            star.classList.remove('active');
        }
    });
}

// Setup character counter
function setupCharacterCounter() {
    const textarea = document.getElementById('comments');
    const counter = document.getElementById('char-count');

    if (textarea && counter) {
        textarea.addEventListener('input', function() {
            counter.textContent = this.value.length;
        });
    }
}

// Submit review form
async function submitReviewForm(e) {
    e.preventDefault();

    // Show loading state
    const loadingDiv = document.getElementById('loading');
    loadingDiv.classList.remove('hidden');

    // Collect form data
    const formData = {
        reference: document.getElementById('reference').value || null,
        email: document.getElementById('email').value || null,
        rating_overall: document.getElementById('rating-overall').value || 0,
        rating_facilities: document.getElementById('rating-facilities').value || 0,
        rating_safety: document.getElementById('rating-safety').value || 0,
        rating_staff: document.getElementById('rating-staff').value || 0,
        rating_process: document.getElementById('rating-process').value || 0,
        rating_communication: document.getElementById('rating-communication').value || 0,
        comments: document.getElementById('comments').value || null
    };

    try {
        const response = await apiCall('api/submit-review.php', 'POST', formData);

        if (response.success) {
            // Hide form, show success message
            document.getElementById('review-form').style.display = 'none';
            document.getElementById('success-message').classList.remove('hidden');
            loadingDiv.classList.add('hidden');
        } else {
            showError(response.message || 'Failed to submit feedback');
            loadingDiv.classList.add('hidden');
        }
    } catch (error) {
        showError('Error submitting feedback: ' + error.message);
        loadingDiv.classList.add('hidden');
    }
}