// Toggle mobile menu
function toggleMobileMenu() {
    const menu = document.getElementById('mobile-menu');
    menu.classList.toggle('hidden');
}

// Show loading spinner
function showLoading() {
    const loader = document.getElementById('loading-spinner');
    if (loader) {
        loader.classList.remove('hidden');
    }
}

// Hide loading spinner
function hideLoading() {
    const loader = document.getElementById('loading-spinner');
    if (loader) {
        loader.classList.add('hidden');
    }
}

// Dynamic subject loading based on category selection
function loadSubjects(categoryId) {
    // In a real implementation, this would make an AJAX call to fetch subjects
    console.log('Loading subjects for category ID:', categoryId);
    
    // For demo purposes, we'll just show an alert
    if (categoryId) {
        alert('In a full implementation, subjects for category ID ' + categoryId + ' would be loaded dynamically.');
    }
}

// Form validation for question submission
function validateQuestionForm() {
    const category = document.getElementById('category').value;
    const subject = document.getElementById('subject').value;
    const question = document.getElementById('question').value.trim();
    
    if (!category) {
        alert('Please select a category');
        return false;
    }
    
    if (!subject) {
        alert('Please select a subject');
        return false;
    }
    
    if (!question) {
        alert('Please enter your question');
        return false;
    }
    
    showLoading();
    return true;
}

// Initialize event listeners when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Category change listener
    const categorySelect = document.getElementById('category');
    if (categorySelect) {
        categorySelect.addEventListener('change', function() {
            loadSubjects(this.value);
        });
    }
    
    // Form submission listener
    const questionForm = document.getElementById('question-form');
    if (questionForm) {
        questionForm.addEventListener('submit', function(e) {
            if (!validateQuestionForm()) {
                e.preventDefault();
            }
        });
    }
});

// Animation demo function
function playDemoAnimation() {
    const element = document.getElementById('demo-animation');
    if (element) {
        element.classList.add('bounce');
        setTimeout(() => {
            element.classList.remove('bounce');
        }, 2000);
    }
}