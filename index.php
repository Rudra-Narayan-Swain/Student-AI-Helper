<?php
require_once 'includes/auth.php';
redirectIfLoggedIn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI-Powered Animated Learning Platform</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Animate.css for animations -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <style>
        .hero-bg {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
        }
        .floating-shape {
            position: absolute;
            border-radius: 50%;
            opacity: 0.1;
            animation: float 6s ease-in-out infinite;
        }
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        .feature-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .stats-card {
            transition: all 0.3s ease;
        }
        .stats-card:hover {
            transform: scale(1.05);
        }
        .animated-text {
            background: linear-gradient(to right, #667eea, #764ba2, #f093fb, #f5576c);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-md fixed w-full z-10">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <i class="fas fa-robot text-blue-500 text-2xl mr-2"></i>
                    <h1 class="text-2xl font-bold text-gray-800">AI<span class="text-blue-500">Learn</span></h1>
                </div>
                <div>
                    <a href="login.php" class="bg-blue-500 hover:bg-blue-600 text-white px-6 py-2 rounded-full font-medium mr-3 transition duration-300 transform hover:scale-105">
                        <i class="fas fa-sign-in-alt mr-1"></i> Login
                    </a>
                    <a href="register.php" class="bg-gradient-to-r from-purple-500 to-pink-500 hover:from-purple-600 hover:to-pink-600 text-white px-6 py-2 rounded-full font-medium transition duration-300 transform hover:scale-105">
                        <i class="fas fa-user-plus mr-1"></i> Register
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="hero-bg min-h-screen flex items-center pt-16">
        <!-- Floating shapes -->
        <div class="floating-shape w-64 h-64 bg-blue-300 top-20 left-10"></div>
        <div class="floating-shape w-48 h-48 bg-purple-300 bottom-20 right-10"></div>
        <div class="floating-shape w-32 h-32 bg-pink-300 top-1/3 right-1/4"></div>
        
        <div class="container mx-auto px-4 text-center text-white relative z-10">
            <div class="animate__animated animate__fadeInDown">
                <h1 class="text-5xl md:text-7xl font-bold mb-6">
                    Learn with <span class="animated-text">AI-Powered</span> Animations
                </h1>
                <p class="text-xl md:text-2xl mb-8 max-w-3xl mx-auto">
                    Transform your learning experience with cutting-edge AI technology that explains complex concepts through interactive animated visuals.
                </p>
            </div>
            <div class="animate__animated animate__fadeInUp animate__delay-1s">
                <a href="register.php" class="bg-white text-blue-600 px-8 py-4 rounded-full text-xl font-bold hover:bg-blue-100 transition duration-300 transform hover:scale-105 shadow-xl inline-flex items-center">
                    <i class="fas fa-rocket mr-3"></i> Start Learning Now
                </a>
                <div class="mt-6 flex justify-center space-x-4">
                    <div class="bg-black bg-opacity-20 px-4 py-2 rounded-full">
                        <i class="fas fa-users mr-2"></i> 10,000+ Students
                    </div>
                    <div class="bg-black bg-opacity-20 px-4 py-2 rounded-full">
                        <i class="fas fa-check-circle mr-2"></i> 98% Satisfaction
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-12 bg-white">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-6">
                <div class="stats-card bg-gradient-to-br from-blue-50 to-indigo-50 p-6 rounded-xl text-center shadow-md">
                    <i class="fas fa-graduation-cap text-3xl text-blue-500 mb-3"></i>
                    <div class="text-3xl font-bold text-gray-800">50K+</div>
                    <div class="text-gray-600">Students</div>
                </div>
                <div class="stats-card bg-gradient-to-br from-purple-50 to-pink-50 p-6 rounded-xl text-center shadow-md">
                    <i class="fas fa-question-circle text-3xl text-purple-500 mb-3"></i>
                    <div class="text-3xl font-bold text-gray-800">100K+</div>
                    <div class="text-gray-600">Questions Answered</div>
                </div>
                <div class="stats-card bg-gradient-to-br from-green-50 to-teal-50 p-6 rounded-xl text-center shadow-md">
                    <i class="fas fa-book text-3xl text-green-500 mb-3"></i>
                    <div class="text-3xl font-bold text-gray-800">500+</div>
                    <div class="text-gray-600">Topics Covered</div>
                </div>
                <div class="stats-card bg-gradient-to-br from-yellow-50 to-orange-50 p-6 rounded-xl text-center shadow-md">
                    <i class="fas fa-star text-3xl text-yellow-500 mb-3"></i>
                    <div class="text-3xl font-bold text-gray-800">4.9/5</div>
                    <div class="text-gray-600">Average Rating</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">Why Choose Our Platform?</h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Experience the future of learning with our innovative AI-powered animated platform
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-10">
                <div class="feature-card bg-white p-8 rounded-2xl shadow-lg transition duration-500 ease-in-out transform hover:-translate-y-2">
                    <div class="w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-robot text-blue-500 text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-4 text-gray-800">AI-Powered Explanations</h3>
                    <p class="text-gray-600 mb-4">
                        Get detailed explanations for your questions powered by advanced AI models including OpenAI, Gemini, and Claude.
                    </p>
                    <div class="flex items-center text-blue-500 font-medium">
                        <span>Learn More</span>
                        <i class="fas fa-arrow-right ml-2"></i>
                    </div>
                </div>
                <div class="feature-card bg-white p-8 rounded-2xl shadow-lg transition duration-500 ease-in-out transform hover:-translate-y-2">
                    <div class="w-16 h-16 bg-purple-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-film text-purple-500 text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-4 text-gray-800">Animated Learning</h3>
                    <p class="text-gray-600 mb-4">
                        Visualize complex concepts with interactive animations and diagrams that make learning engaging and memorable.
                    </p>
                    <div class="flex items-center text-purple-500 font-medium">
                        <span>Learn More</span>
                        <i class="fas fa-arrow-right ml-2"></i>
                    </div>
                </div>
                <div class="feature-card bg-white p-8 rounded-2xl shadow-lg transition duration-500 ease-in-out transform hover:-translate-y-2">
                    <div class="w-16 h-16 bg-green-100 rounded-full flex items-center justify-center mb-6">
                        <i class="fas fa-clipboard-list text-green-500 text-2xl"></i>
                    </div>
                    <h3 class="text-2xl font-bold mb-4 text-gray-800">Exam Preparation</h3>
                    <p class="text-gray-600 mb-4">
                        Tailored content for NEET, JEE, Government Exams, and School curriculum with personalized study plans.
                    </p>
                    <div class="flex items-center text-green-500 font-medium">
                        <span>Learn More</span>
                        <i class="fas fa-arrow-right ml-2"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-16 bg-white">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">How It Works</h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Get started in four simple steps and transform your learning journey
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
                <div class="text-center group">
                    <div class="relative mb-8">
                        <div class="w-20 h-20 bg-blue-500 rounded-full flex items-center justify-center mx-auto text-white text-2xl font-bold group-hover:bg-blue-600 transition duration-300">
                            1
                        </div>
                        <div class="absolute inset-0 w-20 h-20 border-4 border-blue-200 rounded-full mx-auto opacity-0 group-hover:opacity-100 transition duration-300 animate-ping"></div>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Sign Up</h3>
                    <p class="text-gray-600">
                        Create your account and choose your exam category and subjects.
                    </p>
                </div>
                <div class="text-center group">
                    <div class="relative mb-8">
                        <div class="w-20 h-20 bg-purple-500 rounded-full flex items-center justify-center mx-auto text-white text-2xl font-bold group-hover:bg-purple-600 transition duration-300">
                            2
                        </div>
                        <div class="absolute inset-0 w-20 h-20 border-4 border-purple-200 rounded-full mx-auto opacity-0 group-hover:opacity-100 transition duration-300 animate-ping"></div>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Ask Question</h3>
                    <p class="text-gray-600">
                        Type your question or upload an image of your doubt with detailed context.
                    </p>
                </div>
                <div class="text-center group">
                    <div class="relative mb-8">
                        <div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center mx-auto text-white text-2xl font-bold group-hover:bg-green-600 transition duration-300">
                            3
                        </div>
                        <div class="absolute inset-0 w-20 h-20 border-4 border-green-200 rounded-full mx-auto opacity-0 group-hover:opacity-100 transition duration-300 animate-ping"></div>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">AI Analysis</h3>
                    <p class="text-gray-600">
                        Our AI analyzes your question and generates a comprehensive explanation.
                    </p>
                </div>
                <div class="text-center group">
                    <div class="relative mb-8">
                        <div class="w-20 h-20 bg-pink-500 rounded-full flex items-center justify-center mx-auto text-white text-2xl font-bold group-hover:bg-pink-600 transition duration-300">
                            4
                        </div>
                        <div class="absolute inset-0 w-20 h-20 border-4 border-pink-200 rounded-full mx-auto opacity-0 group-hover:opacity-100 transition duration-300 animate-ping"></div>
                    </div>
                    <h3 class="text-xl font-bold mb-3 text-gray-800">Animated Result</h3>
                    <p class="text-gray-600">
                        View animated explanation to understand concepts visually with interactive elements.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonials -->
    <section class="py-16 bg-gradient-to-r from-blue-50 to-purple-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-16">
                <h2 class="text-4xl font-bold text-gray-800 mb-4">What Students Say</h2>
                <p class="text-xl text-gray-600 max-w-2xl mx-auto">
                    Hear from students who have transformed their learning experience
                </p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-blue-500"></i>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-bold text-gray-800">Priya Sharma</h4>
                            <p class="text-gray-600 text-sm">NEET Aspirant</p>
                        </div>
                    </div>
                    <div class="flex text-yellow-400 mb-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="text-gray-600 italic">
                        "This platform helped me understand complex biology concepts through amazing animations. My NEET score improved by 30%!"
                    </p>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-purple-500"></i>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-bold text-gray-800">Rahul Patel</h4>
                            <p class="text-gray-600 text-sm">JEE Main Student</p>
                        </div>
                    </div>
                    <div class="flex text-yellow-400 mb-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star-half-alt"></i>
                    </div>
                    <p class="text-gray-600 italic">
                        "The AI explanations are incredibly detailed and the animations make difficult physics concepts easy to grasp. Highly recommended!"
                    </p>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-lg">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                            <i class="fas fa-user text-green-500"></i>
                        </div>
                        <div class="ml-4">
                            <h4 class="font-bold text-gray-800">Anjali Gupta</h4>
                            <p class="text-gray-600 text-sm">UPSC Aspirant</p>
                        </div>
                    </div>
                    <div class="flex text-yellow-400 mb-4">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="text-gray-600 italic">
                        "As a government exam aspirant, this platform simplified my GS preparation with excellent visual explanations. Cleared prelims in first attempt!"
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-20 bg-gradient-to-r from-blue-600 to-purple-700 text-white">
        <div class="container mx-auto px-4 text-center">
            <h2 class="text-4xl font-bold mb-6">Ready to Transform Your Learning?</h2>
            <p class="text-xl mb-8 max-w-2xl mx-auto">
                Join thousands of students who are already learning smarter with our AI-powered platform
            </p>
            <div class="flex flex-col sm:flex-row justify-center gap-4">
                <a href="register.php" class="bg-white text-blue-600 px-8 py-4 rounded-full text-xl font-bold hover:bg-blue-100 transition duration-300 transform hover:scale-105 shadow-xl inline-flex items-center justify-center">
                    <i class="fas fa-user-plus mr-3"></i> Create Free Account
                </a>
                <a href="login.php" class="bg-transparent border-2 border-white text-white px-8 py-4 rounded-full text-xl font-bold hover:bg-white hover:text-blue-600 transition duration-300 transform hover:scale-105 inline-flex items-center justify-center">
                    <i class="fas fa-play-circle mr-3"></i> Watch Demo
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-gray-900 text-white py-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <div class="flex items-center mb-4">
                        <i class="fas fa-robot text-blue-500 text-2xl mr-2"></i>
                        <h3 class="text-2xl font-bold">AI<span class="text-blue-500">Learn</span></h3>
                    </div>
                    <p class="text-gray-400 mb-4">
                        Revolutionizing education with AI-powered animated learning experiences.
                    </p>
                    <div class="flex space-x-4">
                        <a href="#" class="text-gray-400 hover:text-white">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="text-gray-400 hover:text-white">
                            <i class="fab fa-linkedin-in"></i>
                        </a>
                    </div>
                </div>
                <div>
                    <h4 class="text-lg font-bold mb-4">Quick Links</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white">Home</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">About Us</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Courses</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Blog</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Contact</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-bold mb-4">Exams</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white">NEET</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">JEE Main</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">UPSC</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">SSC</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white">Banking</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="text-lg font-bold mb-4">Contact Info</h4>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-start">
                            <i class="fas fa-map-marker-alt mt-1 mr-3"></i>
                            <span>123 Education Street, Learning City, LC 10001</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-phone mr-3"></i>
                            <span>+1 (555) 123-4567</span>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope mr-3"></i>
                            <span>info@ailearn.com</span>
                        </li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-400">
                <p>&copy; 2025 AI Learning Platform. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="fixed bottom-6 right-6 bg-blue-500 text-white p-3 rounded-full shadow-lg hover:bg-blue-600 transition duration-300 opacity-0 invisible">
        <i class="fas fa-arrow-up"></i>
    </button>

    <!-- JavaScript for scroll effects -->
    <script>
        // Back to top button
        const backToTopButton = document.getElementById('backToTop');
        
        window.addEventListener('scroll', () => {
            if (window.pageYOffset > 300) {
                backToTopButton.classList.remove('opacity-0', 'invisible');
                backToTopButton.classList.add('opacity-100', 'visible');
            } else {
                backToTopButton.classList.remove('opacity-100', 'visible');
                backToTopButton.classList.add('opacity-0', 'invisible');
            }
        });
        
        backToTopButton.addEventListener('click', () => {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
        
        // Simple animation on scroll
        document.addEventListener('DOMContentLoaded', function() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate__animated', 'animate__fadeInUp');
                    }
                });
            }, {
                threshold: 0.1
            });
            
            document.querySelectorAll('.feature-card, .stats-card').forEach(card => {
                observer.observe(card);
            });
        });
    </script>
</body>
</html>