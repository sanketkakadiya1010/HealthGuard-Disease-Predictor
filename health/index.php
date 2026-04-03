<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HealthGuard - Chronic Disease Risk Predictor</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        /* Custom styles for better aesthetics and responsiveness */
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
            line-height: 1.6;
            color: #333;
        }
        .card {
            background-color: white;
            border-radius: 0.75rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            transition: all 0.3s ease;
            overflow: hidden; /* Ensures rounded corners apply to content */
        }
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 15px -3px rgb(0 0 0 / 0.1), 0 4px 6px -4px rgb(0 0 0 / 0.1);
        }
        .btn-primary {
            background-color: #2563eb;
            color: white;
            font-weight: 600;
            padding: 0.75rem 1.5rem;
            border-radius: 0.5rem;
            transition: background-color 0.3s ease, transform 0.2s ease;
            display: inline-flex; /* For icon alignment */
            align-items: center;
            justify-content: center;
        }
        .btn-primary:hover {
            background-color: #1d4ed8;
            transform: translateY(-2px);
        }
        .btn-primary:active {
            transform: translateY(0);
        }
        .form-input {
            width: 100%;
            padding: 0.75rem;
            border: 1px solid #d1d5db;
            border-radius: 0.5rem;
            transition: border-color 0.3s, box-shadow 0.3s;
        }
        .form-input:focus {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgb(37 99 235 / 0.2);
        }
        .tab {
            cursor: pointer;
            padding: 0.75rem 1.5rem;
            border-bottom: 2px solid transparent;
            transition: all 0.3s ease;
            font-weight: 500;
            color: #6b7280;
        }
        .tab.active {
            color: #2563eb;
            border-bottom-color: #2563eb;
            font-weight: 600;
        }
        .tab-content {
            display: none;
            animation: fadeIn 0.5s ease-out; /* Fade in effect for tab content */
        }
        .tab-content.active {
            display: block;
        }
        #results-section {
            display: none;
        }

        /* Mobile menu specific styles */
        .mobile-menu {
            display: none; /* Hidden by default */
            flex-direction: column;
            background-color: white;
            position: absolute;
            top: 100%; /* Position right below the header */
            left: 0;
            width: 100%;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1);
            padding: 1rem 0;
            border-radius: 0 0 0.75rem 0.75rem; /* Rounded bottom corners */
            z-index: 40; /* Ensure it's above other content but below sticky header */
            transform-origin: top;
            transform: scaleY(0); /* Start hidden and scaled down */
            opacity: 0;
            transition: transform 0.3s ease-out, opacity 0.3s ease-out;
        }
        .mobile-menu.active {
            display: flex;
            transform: scaleY(1); /* Scale up to show */
            opacity: 1;
        }
        .mobile-menu a, .mobile-menu span {
            padding: 0.75rem 1.5rem;
            color: #4b5563;
            text-align: center;
            border-bottom: 1px solid #e5e7eb;
            transition: background-color 0.2s ease, color 0.2s ease;
        }
        .mobile-menu a:last-child, .mobile-menu span:last-child {
            border-bottom: none;
        }
        .mobile-menu a:hover {
            background-color: #f3f4f6;
            color: #2563eb;
        }

        /* Keyframe for fade-in animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="text-gray-800">

    <header class="bg-white shadow-md sticky top-0 z-50">
        <nav class="container mx-auto px-6 py-4 flex justify-between items-center relative">
            <a href="index.php" class="text-2xl font-bold text-blue-600 flex items-center space-x-2">
                <i class="fas fa-shield-heart"></i> <span>HealthGuard</span>
            </a>
            <!-- Desktop Navigation -->
            <div class="hidden md:flex items-center space-x-6">
                <a href="#features" class="text-gray-600 hover:text-blue-600 smooth-scroll font-medium">Features</a>
                <a href="#how-it-works" class="text-gray-600 hover:text-blue-600 smooth-scroll font-medium">How It Works</a>
                <a href="#contact" class="text-gray-600 hover:text-blue-600 smooth-scroll font-medium">Contact</a>
            </div>
            <!-- Auth Buttons and Mobile Menu Toggle -->
            <div class="flex items-center space-x-4">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="text-gray-600 font-semibold hidden md:block">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-lg shadow-md transition duration-300">Log Out</a>
                <?php else: ?>
                    <a href="login.html" class="bg-gray-200 hover:bg-gray-300 text-gray-800 font-semibold py-2 px-4 rounded-lg">Log In</a>
                    <a href="signup.html" class="btn-primary">Sign Up</a>
                <?php endif; ?>
                <button id="mobile-menu-button" class="md:hidden text-gray-600 text-2xl p-2 rounded-md hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
            <!-- Mobile Menu Content -->
            <div id="mobile-menu" class="mobile-menu md:hidden">
                <a href="#features" class="smooth-scroll">Features</a>
                <a href="#how-it-works" class="smooth-scroll">How It Works</a>
                <a href="#contact" class="smooth-scroll">Contact</a>
                <?php if(isset($_SESSION['user_id'])): ?>
                    <span class="text-gray-600 font-semibold py-2 px-4 text-center border-t border-gray-200 mt-2 pt-2">Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</span>
                    <a href="logout.php" class="bg-red-500 hover:bg-red-600 text-white font-semibold py-2 px-4 rounded-lg mx-4 my-2 text-center">Log Out</a>
                <?php else: ?>
                    <a href="login.html" class="py-2 px-4 text-gray-800">Log In</a>
                    <a href="signup.html" class="py-2 px-4 btn-primary rounded-lg mx-4 my-2 text-center">Sign Up</a>
                <?php endif; ?>
            </div>
        </nav>
    </header>

    <main class="container mx-auto px-6 py-12">

        <section class="text-center mb-20">
            <h1 class="text-4xl md:text-5xl font-extrabold mb-4 leading-tight">Predict Your Health Future, Today.</h1>
            <p class="text-lg text-gray-600 max-w-3xl mx-auto mb-8">Our advanced AI analyzes your health data to predict the risk of chronic diseases, offering personalized recommendations to help you live a healthier life.</p>
            <?php if(!isset($_SESSION['user_id'])): ?>
                <button onclick="window.location.href='signup.html'" class="btn-primary text-lg px-8 py-3">Get Started <i class="fas fa-arrow-right ml-2"></i></button>
            <?php else: ?>
                <button onclick="scrollToForm()" class="btn-primary text-lg px-8 py-3">Get Your Free Analysis <i class="fas fa-flask ml-2"></i></button>
            <?php endif; ?>
        </section>

        <!-- Features Section -->
        <section id="features" class="mb-20 py-12 bg-white rounded-lg shadow-md">
            <h2 class="text-3xl font-bold text-center mb-10 text-blue-800">Key Features of HealthGuard</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center px-6">
                <div class="p-6 bg-blue-50 rounded-lg shadow-sm flex flex-col items-center">
                    <i class="fas fa-robot text-5xl text-blue-600 mb-4"></i>
                    <h3 class="text-xl font-semibold mb-2">Advanced AI Prediction</h3>
                    <p class="text-gray-700">Utilizes state-of-the-art machine learning algorithms to accurately assess your individual risk for chronic diseases like diabetes, heart disease, and cancer.</p>
                </div>
                <div class="p-6 bg-green-50 rounded-lg shadow-sm flex flex-col items-center">
                    <i class="fas fa-notes-medical text-5xl text-green-600 mb-4"></i>
                    <h3 class="text-xl font-semibold mb-2">Personalized Recommendations</h3>
                    <p class="text-gray-700">Receive actionable and tailored health advice based on your unique risk profile, guiding you towards better health outcomes and proactive prevention.</p>
                </div>
                <div class="p-6 bg-purple-50 rounded-lg shadow-sm flex flex-col items-center">
                    <i class="fas fa-chart-line text-5xl text-purple-600 mb-4"></i>
                    <h3 class="text-xl font-semibold mb-2">Intuitive Visual Reports</h3>
                    <p class="text-gray-700">Understand your health status at a glance with clear, interactive charts and an overall risk score, making complex data easy to comprehend.</p>
                </div>
            </div>
        </section>

        <!-- How It Works Section -->
        <section id="how-it-works" class="mb-20 py-12 bg-blue-50 rounded-lg shadow-md">
            <h2 class="text-3xl font-bold text-center mb-10 text-blue-800">How HealthGuard Works</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 text-center px-6">
                <div class="p-6 bg-white rounded-lg shadow-sm flex flex-col items-center">
                    <div class="flex items-center justify-center w-16 h-16 mx-auto bg-blue-600 text-white rounded-full mb-4 text-3xl font-bold shadow-md">1</div>
                    <h3 class="text-xl font-semibold mb-2">Input Your Health Data</h3>
                    <p class="text-gray-700">Securely enter key health metrics and lifestyle information into our user-friendly assessment form.</p>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-sm flex flex-col items-center">
                    <div class="flex items-center justify-center w-16 h-16 mx-auto bg-blue-600 text-white rounded-full mb-4 text-3xl font-bold shadow-md">2</div>
                    <h3 class="text-xl font-semibold mb-2">AI Model Analysis</h3>
                    <p class="text-gray-700">Our powerful AI model processes your data, identifying patterns and calculating your personalized risk probabilities.</p>
                </div>
                <div class="p-6 bg-white rounded-lg shadow-sm flex flex-col items-center">
                    <div class="flex items-center justify-center w-16 h-16 mx-auto bg-blue-600 text-white rounded-full mb-4 text-3xl font-bold shadow-md">3</div>
                    <h3 class="text-xl font-semibold mb-2">Receive Your Custom Report</h3>
                    <p class="text-gray-700">Get an instant, comprehensive report with clear risk percentages and actionable recommendations to guide your health journey.</p>
                </div>
            </div>
        </section>

        <?php if(isset($_SESSION['user_id'])): ?>
        <section id="prediction-form" class="mb-20">
            <div class="max-w-4xl mx-auto card p-8">
                <h2 class="text-3xl font-bold text-center mb-8 text-blue-800">Chronic Disease Risk Assessment</h2>
                <form id="health-form">
                    <div class="border-b border-gray-200 mb-8">
                        <nav class="flex flex-wrap -mb-px" aria-label="Tabs">
                            <a onclick="switchTab(event, 'personal')" class="tab active flex-grow text-center">Personal Info</a>
                            <a onclick="switchTab(event, 'biometrics')" class="tab flex-grow text-center">Biometrics</a>
                            <a onclick="switchTab(event, 'lifestyle')" class="tab flex-grow text-center">Lifestyle</a>
                        </nav>
                    </div>

                    <div id="personal" class="tab-content active">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="age" class="block text-sm font-medium text-gray-700 mb-1">Age <span class="text-gray-500 text-xs">(1-120 years)</span></label>
                                <input type="number" id="age" name="age" class="form-input" placeholder="e.g., 45" required min="1" max="120">
                            </div>
                            <div>
                                <label for="gender" class="block text-sm font-medium text-gray-700 mb-1">Gender</label>
                                <select id="gender" name="gender" class="form-input" required>
                                    <option value="">Select Gender</option>
                                    <option value="Male">Male</option>
                                    <option value="Female">Female</option>
                                    <option value="Other">Other</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <div id="biometrics" class="tab-content">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="bmi" class="block text-sm font-medium text-gray-700 mb-1">Body Mass Index (BMI) <span class="text-gray-500 text-xs">(10.0-60.0)</span></label>
                                <input type="number" step="0.1" id="bmi" name="bmi" class="form-input" placeholder="e.g., 24.5" required min="10" max="60">
                            </div>
                            <div>
                                <label for="blood-pressure" class="block text-sm font-medium text-gray-700 mb-1">Systolic Blood Pressure (mmHg) <span class="text-gray-500 text-xs">(70-200)</span></label>
                                <input type="number" id="blood-pressure" name="blood_pressure" class="form-input" placeholder="e.g., 120" required min="70" max="200">
                            </div>
                            <div>
                                <label for="cholesterol" class="block text-sm font-medium text-gray-700 mb-1">Total Cholesterol (mg/dL) <span class="text-gray-500 text-xs">(100-400)</span></label>
                                <input type="number" id="cholesterol" name="cholesterol" class="form-input" placeholder="e.g., 200" required min="100" max="400">
                            </div>
                            <div>
                                <label for="glucose" class="block text-sm font-medium text-gray-700 mb-1">Fasting Glucose Level (mg/dL) <span class="text-gray-500 text-xs">(50-300)</span></label>
                                <input type="number" id="glucose" name="glucose" class="form-input" placeholder="e.g., 90" required min="50" max="300">
                            </div>
                        </div>
                    </div>

                    <div id="lifestyle" class="tab-content">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="smoking" class="block text-sm font-medium text-gray-700 mb-1">Smoking Status</label>
                                <select id="smoking" name="smoking_status" class="form-input" required>
                                    <option value="">Select Status</option>
                                    <option value="Never Smoked">Never Smoked</option>
                                    <option value="Former Smoker">Former Smoker</option>
                                    <option value="Current Smoker">Current Smoker</option>
                                </select>
                            </div>
                            <div>
                                <label for="activity" class="block text-sm font-medium text-gray-700 mb-1">Physical Activity (minutes/week) <span class="text-gray-500 text-xs">(0-1000 mins)</span></label>
                                <input type="number" id="activity" name="physical_activity" class="form-input" placeholder="e.g., 150" required min="0" max="1000">
                            </div>
                        </div>
                    </div>

                    <div class="mt-10 text-center">
                        <button type="submit" class="btn-primary text-lg w-full md:w-auto px-8 py-3">
                            <i class="fas fa-cogs mr-2"></i> Analyze My Risk
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <section id="results-section" class="mb-20">
            <div class="max-w-5xl mx-auto">
                <h2 class="text-3xl font-bold text-center mb-10 text-blue-800">Your Health Risk Profile</h2>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <div class="card p-6">
                        <h3 class="text-xl font-semibold mb-4 text-center">Predicted Disease Likelihood</h3>
                        <canvas id="riskChart"></canvas>
                    </div>

                    <div class="card p-6 flex flex-col justify-center items-center">
                        <h3 class="text-xl font-semibold mb-4">Overall Risk Score</h3>
                        <div id="overall-risk-gauge" class="w-48 h-48"></div>
                        <p id="risk-level-text" class="text-2xl font-bold mt-4"></p>
                    </div>
                </div>

                <div class="card p-8 mt-10">
                    <h3 class="text-2xl font-bold mb-6"><i class="fas fa-heartbeat mr-2 text-blue-600"></i>Personalized Health Recommendations</h3>
                    <div id="recommendations-list" class="space-y-4">
                        <!-- Recommendations will be dynamically inserted here -->
                    </div>
                </div>
            </div>
        </section>
        <?php else: ?>
            <section class="text-center my-20 p-8 bg-blue-50 rounded-lg shadow-md">
                <h2 class="text-3xl font-bold text-blue-800 mb-4">Unlock Your Full Health Potential!</h2>
                <p class="text-lg text-blue-700 mb-6">
                    Log in or sign up to use our advanced chronic disease risk predictor and receive personalized health recommendations.
                </p>
                <div class="flex flex-col sm:flex-row justify-center space-y-4 sm:space-y-0 sm:space-x-4">
                    <a href="login.html" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg shadow-md transition duration-300">
                        <i class="fas fa-sign-in-alt mr-2"></i> Log In Now
                    </a>
                    <a href="signup.html" class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-lg shadow-md transition duration-300">
                        <i class="fas fa-user-plus mr-2"></i> Create an Account
                    </a>
                </div>
            </section>
        <?php endif; ?>

    </main>

    <footer id="contact" class="bg-gray-800 text-white">
        <div class="container mx-auto px-6 py-12">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div>
                    <h3 class="text-xl font-bold mb-4">HealthGuard</h3>
                    <p class="text-gray-400">Your partner in proactive health management.</p>
                </div>
                <div>
                    <h3 class="text-xl font-bold mb-4">Quick Links</h3>
                    <ul>
                        <li class="mb-2"><a href="#" class="hover:text-blue-400 transition duration-200">Privacy Policy</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-blue-400 transition duration-200">Terms of Service</a></li>
                        <li class="mb-2"><a href="#" class="hover:text-blue-400 transition duration-200">About Us</a></li>
                    </ul>
                </div>
                <div>
                    <h3 class="text-xl font-bold mb-4">Contact Us</h3>
                    <p class="text-gray-400 mb-2"><i class="fas fa-envelope mr-2"></i> support@healthguard.com</p>
                    <p class="text-gray-400"><i class="fas fa-phone mr-2"></i> +1 (555) 123-4567</p>
                </div>
            </div>
            <div class="mt-8 border-t border-gray-700 pt-6 text-center text-gray-500">
                <p>&copy; 2024 HealthGuard. All rights reserved. This is a fictional service for a college project.</p>
            </div>
        </div>
    </footer>

    <script>
        // --- Tab Navigation Logic ---
        function switchTab(event, tabName) {
            event.preventDefault(); // Prevent default anchor link behavior

            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });
            // Deactivate all tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show the selected tab content
            document.getElementById(tabName).classList.add('active');
            // Activate the selected tab
            event.currentTarget.classList.add('active');
        }

        // --- Smooth Scrolling for Header Links ---
        document.querySelectorAll('.smooth-scroll').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault(); // Prevent default jump behavior
                const targetId = this.getAttribute('href'); // Get the target section ID
                if (targetId && targetId !== '#') {
                    document.querySelector(targetId).scrollIntoView({
                        behavior: 'smooth' // Smooth scroll effect
                    });
                }
                // Close mobile menu if it's open after clicking a link
                const mobileMenu = document.getElementById('mobile-menu');
                if (mobileMenu.classList.contains('active')) {
                    mobileMenu.classList.remove('active');
                }
            });
        });

        // --- Scroll to Form Button Logic ---
        function scrollToForm() {
            document.getElementById('prediction-form').scrollIntoView({ behavior: 'smooth' });
        }

        // --- Mobile Menu Toggle Logic ---
        document.getElementById('mobile-menu-button').addEventListener('click', function() {
            const mobileMenu = document.getElementById('mobile-menu');
            mobileMenu.classList.toggle('active'); // Toggle the 'active' class
        });

        // --- Form Submission and Simulated ML API Call ---
        document.getElementById('health-form').addEventListener('submit', async function(e) {
            e.preventDefault(); // Prevent default form submission

            // Basic client-side validation
            const age = parseInt(document.getElementById('age').value);
            const bmi = parseFloat(document.getElementById('bmi').value);
            const bp = parseInt(document.getElementById('blood-pressure').value);
            const cholesterol = parseInt(document.getElementById('cholesterol').value);
            const glucose = parseInt(document.getElementById('glucose').value);
            const activity = parseInt(document.getElementById('activity').value);
            const gender = document.getElementById('gender').value;
            const smoking = document.getElementById('smoking').value;

            // More robust validation checks
            if (!age || age < 1 || age > 120) { alert('Please enter a valid Age (1-120).'); return; }
            if (!gender) { alert('Please select your Gender.'); return; }
            if (!bmi || bmi < 10 || bmi > 60) { alert('Please enter a valid BMI (10.0-60.0).'); return; }
            if (!bp || bp < 70 || bp > 200) { alert('Please enter a valid Systolic Blood Pressure (70-200 mmHg).'); return; }
            if (!cholesterol || cholesterol < 100 || cholesterol > 400) { alert('Please enter valid Total Cholesterol (100-400 mg/dL).'); return; }
            if (!glucose || glucose < 50 || glucose > 300) { alert('Please enter a valid Fasting Glucose Level (50-300 mg/dL).'); return; }
            if (!smoking) { alert('Please select your Smoking Status.'); return; }
            if (activity === null || activity < 0 || activity > 1000) { alert('Please enter valid Physical Activity (0-1000 minutes/week).'); return; }


            // Show loading state on button
            const submitButton = this.querySelector('button[type="submit"]');
            const originalButtonHtml = submitButton.innerHTML;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i> Analyzing...';
            submitButton.disabled = true;

            // Prepare data to send to your PHP backend
            const formData = new FormData(this); // Gets all form data by input 'name' attribute
            // Add any other data not directly from named inputs
            formData.append('gender', gender);
            formData.append('smoking_status', smoking);

            try {
                // --- THIS IS THE CRUCIAL PART FOR REAL ML INTEGRATION ---
                // Instead of setTimeout, you will make an AJAX call to your PHP endpoint.
                // This PHP endpoint (e.g., 'predict_api.php') will then call your Python ML model.
                const response = await fetch('predict_api.php', { // Replace with your actual PHP endpoint
                    method: 'POST',
                    body: formData // Send form data
                });

                if (!response.ok) {
                    throw new Error(`HTTP error! status: ${response.status}`);
                }

                const result = await response.json(); // Parse the JSON response from PHP

                if (result.success) {
                    const { diabetes_risk, heart_risk, cancer_risk } = result.predictions;

                    // Calculate overall risk from the received predictions
                    const overallRisk = (diabetes_risk + heart_risk + cancer_risk) / 3;

                    // Display results using the received data
                    displayResults(diabetes_risk * 100, heart_risk * 100, cancer_risk * 100, overallRisk * 100);
                    generateRecommendations({bmi, bp, glucose, smoking, activity}); // Use original inputs for recommendations

                    // Scroll to results section
                    const resultsSection = document.getElementById('results-section');
                    resultsSection.style.display = 'block';
                    resultsSection.scrollIntoView({ behavior: 'smooth' });

                } else {
                    alert('Prediction failed: ' + result.message);
                }

            } catch (error) {
                console.error('Error during prediction:', error);
                alert('An error occurred during prediction. Please try again later.');
            } finally {
                // Reset button state
                submitButton.innerHTML = originalButtonHtml;
                submitButton.disabled = false;
            }
        });

        // --- Placeholder Risk Calculation Functions (These will be replaced by ML model output) ---
        // These functions are currently used for the client-side simulation.
        // Once you integrate a real ML model, the values will come from your backend.
        function calculateDiabetesRisk(glucose, bmi, age) {
            let risk = 0;
            if (glucose > 125) risk += 0.40; else if (glucose > 100) risk += 0.20;
            if (bmi > 30) risk += 0.30; else if (bmi > 25) risk += 0.15;
            if (age > 60) risk += 0.20; else if (age > 45) risk += 0.10;
            return Math.min(risk, 1.0); // Return as a probability (0-1)
        }

        function calculateHeartRisk(bp, cholesterol, smoking, age) {
            let risk = 0;
            if (bp > 140) risk += 0.30; else if (bp > 130) risk += 0.15;
            if (cholesterol > 240) risk += 0.25; else if (cholesterol > 200) risk += 0.15;
            if (smoking === 'Current Smoker') risk += 0.30; else if (smoking === 'Former Smoker') risk += 0.10;
            if (age > 60) risk += 0.15;
            return Math.min(risk, 1.0); // Return as a probability (0-1)
        }

        function calculateCancerRisk(smoking, age, bmi) {
            let risk = 0;
            if (smoking === 'Current Smoker') risk += 0.40;
            if (age > 65) risk += 0.25;
            if (bmi > 30) risk += 0.20;
            return Math.min(risk, 1.0); // Return as a probability (0-1)
        }

        // --- Chart and Results Display Functions ---
        let riskChartInstance = null;
        function displayResults(diabetes, heart, cancer, overall) {
            // Display risk chart
            const ctx = document.getElementById('riskChart').getContext('2d');
            if (riskChartInstance) {
                riskChartInstance.destroy(); // Destroy existing chart before creating a new one
            }
            riskChartInstance = new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: ['Diabetes', 'Heart Disease', 'Cancer'],
                    datasets: [{
                        label: 'Risk Likelihood (%)',
                        data: [diabetes, heart, cancer],
                        backgroundColor: [
                            'rgba(255, 99, 132, 0.7)', /* Red for Diabetes */
                            'rgba(54, 162, 235, 0.7)', /* Blue for Heart Disease */
                            'rgba(255, 206, 86, 0.7)'  /* Yellow for Cancer */
                        ],
                        borderColor: [
                            'rgba(255, 99, 132, 1)',
                            'rgba(54, 162, 235, 1)',
                            'rgba(255, 206, 86, 1)'
                        ],
                        borderWidth: 1,
                        borderRadius: 5, /* Rounded bars */
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: true,
                    plugins: {
                        legend: {
                            display: false // Hide legend as labels are self-explanatory
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    return context.dataset.label + ': ' + context.parsed.y + '%';
                                }
                            }
                        }
                    },
                    scales: {
                        y: {
                            beginAtZero: true,
                            max: 100,
                            title: {
                                display: true,
                                text: 'Likelihood (%)',
                                color: '#4b5563'
                            },
                            grid: {
                                color: '#e5e7eb'
                            }
                        },
                        x: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });

            // Display overall risk gauge
            const gaugeEl = document.getElementById('overall-risk-gauge');
            const riskLevelText = document.getElementById('risk-level-text');
            let riskColor, riskText;
            if (overall < 33) {
                riskColor = '#22c55e'; // Green
                riskText = 'Low Risk';
            } else if (overall < 66) {
                riskColor = '#f59e0b'; // Amber
                riskText = 'Moderate Risk';
            } else {
                riskColor = '#ef4444'; // Red
                riskText = 'High Risk';
            }
            gaugeEl.innerHTML = `
                <svg viewBox="0 0 120 120" class="w-full h-full">
                    <circle cx="60" cy="60" r="54" fill="none" stroke="#e5e7eb" stroke-width="12" />
                    <circle cx="60" cy="60" r="54" fill="none" stroke="${riskColor}" stroke-width="12"
                            stroke-dasharray="${2 * Math.PI * 54}"
                            stroke-dashoffset="${(2 * Math.PI * 54) * (1 - overall / 100)}"
                            transform="rotate(-90 60 60)" stroke-linecap="round"
                            style="transition: stroke-dashoffset 1.5s ease-out;" />
                    <text x="60" y="65" text-anchor="middle" font-size="24" font-weight="bold" fill="${riskColor}">${Math.round(overall)}%</text>
                </svg>
            `;
            riskLevelText.textContent = riskText;
            riskLevelText.style.color = riskColor;
        }
        
        // --- Recommendation Generation ---
        function generateRecommendations(data) {
            const list = document.getElementById('recommendations-list');
            list.innerHTML = ''; // Clear previous recommendations
            let recommendations = [];

            // BMI recommendations
            if (data.bmi >= 25 && data.bmi < 30) {
                recommendations.push({
                    icon: 'fa-weight',
                    color: 'text-orange-500',
                    title: 'Manage Your Weight',
                    text: `Your BMI of ${data.bmi} is in the overweight range. Aim for a healthy weight through a balanced diet and regular exercise to significantly lower your risk.`
                });
            } else if (data.bmi >= 30) {
                recommendations.push({
                    icon: 'fa-weight',
                    color: 'text-red-500',
                    title: 'Address Obesity',
                    text: `Your BMI of ${data.bmi} indicates obesity. This significantly increases your risk for multiple chronic diseases. Please consult a doctor for a comprehensive weight management plan.`
                });
            }
            else {
                recommendations.push({
                    icon: 'fa-check-circle',
                    color: 'text-green-500',
                    title: 'Maintain Healthy Weight',
                    text: `Your BMI of ${data.bmi} is in a healthy range. Continue your current lifestyle to maintain this positive metric.`
                });
            }

            // Blood Pressure recommendations
            if (data.bp >= 130 && data.bp <= 139) { // Pre-hypertension
                recommendations.push({
                    icon: 'fa-heartbeat',
                    color: 'text-yellow-600',
                    title: 'Monitor Blood Pressure Closely',
                    text: `Your blood pressure (${data.bp} mmHg) is elevated (pre-hypertension). Focus on lifestyle changes like a low-sodium diet and regular exercise. Consult your doctor.`
                });
            } else if (data.bp >= 140) { // Hypertension
                recommendations.push({
                    icon: 'fa-heartbeat',
                    color: 'text-red-500',
                    title: 'Manage High Blood Pressure',
                    text: `Your blood pressure (${data.bp} mmHg) is high. This significantly increases your risk of heart disease. It's crucial to reduce salt intake, limit alcohol, and follow your doctor's advice on medication if prescribed.`
                });
            } else {
                 recommendations.push({
                    icon: 'fa-heartbeat',
                    color: 'text-green-500',
                    title: 'Healthy Blood Pressure',
                    text: `Your blood pressure (${data.bp} mmHg) is in a healthy range. Keep up your healthy habits.`
                });
            }

            // Glucose recommendations
            if (data.glucose >= 100 && data.glucose <= 125) { // Pre-diabetes
                recommendations.push({
                    icon: 'fa-tint',
                    color: 'text-orange-500',
                    title: 'Address Elevated Blood Sugar',
                    text: `Your fasting glucose (${data.glucose} mg/dL) indicates pre-diabetes. Lifestyle changes, including diet and exercise, are crucial to prevent progression to Type 2 diabetes.`
                });
            } else if (data.glucose > 125) { // Diabetes
                recommendations.push({
                    icon: 'fa-tint',
                    color: 'text-red-500',
                    title: 'Manage High Blood Sugar',
                    text: `Your fasting glucose (${data.glucose} mg/dL) is indicative of high blood sugar (potential diabetes). Prompt consultation with a healthcare professional is essential for diagnosis and management.`
                });
            } else {
                 recommendations.push({
                    icon: 'fa-tint',
                    color: 'text-green-500',
                    title: 'Healthy Blood Glucose',
                    text: `Your fasting glucose (${data.glucose} mg/dL) is within a healthy range. Continue monitoring your diet.`
                });
            }

            // Smoking recommendations
            if (data.smoking === 'Current Smoker') {
                recommendations.push({
                    icon: 'fa-smoking-ban',
                    color: 'text-red-600',
                    title: 'Quit Smoking Immediately',
                    text: 'Smoking is a major risk factor for almost all chronic diseases, including heart disease and various cancers. Quitting is the single most impactful step you can take for your health.'
                });
            } else if (data.smoking === 'Former Smoker') {
                recommendations.push({
                    icon: 'fa-lungs',
                    color: 'text-blue-500',
                    title: 'Maintain Non-Smoking Status',
                    text: 'Congratulations on quitting smoking! Continue to avoid tobacco products to further reduce your long-term health risks.'
                });
            } else { // Never Smoked
                recommendations.push({
                    icon: 'fa-leaf',
                    color: 'text-green-500',
                    title: 'Continue Being Smoke-Free',
                    text: 'Maintaining a smoke-free lifestyle is excellent for your long-term health and significantly reduces your risk of chronic diseases.'
                });
            }

            // Physical Activity recommendations
            if (data.activity < 75) { // Very low activity
                recommendations.push({
                    icon: 'fa-walking',
                    color: 'text-red-500',
                    title: 'Significantly Increase Physical Activity',
                    text: `You're currently getting ${data.activity} minutes of exercise per week, which is very low. Aim for at least 150 minutes of moderate-intensity or 75 minutes of vigorous-intensity activity weekly to significantly improve your health.`
                });
            } else if (data.activity < 150) { // Below recommended
                recommendations.push({
                    icon: 'fa-walking',
                    color: 'text-yellow-500',
                    title: 'Increase Physical Activity',
                    text: `You're currently getting ${data.activity} minutes of exercise per week. Aim for at least 150 minutes of moderate-intensity activity to improve your cardiovascular health and overall well-being.`
                });
            } else {
                recommendations.push({
                    icon: 'fa-award',
                    color: 'text-green-500',
                    title: 'Excellent Physical Activity Level',
                    text: `You're meeting the recommended physical activity guidelines. Keep up the excellent work; it's vital for preventing chronic diseases!`
                });
            }

            // General Recommendation (always include)
            recommendations.push({
                icon: 'fa-user-md',
                color: 'text-gray-600',
                title: 'Consult a Healthcare Professional',
                text: 'These predictions and recommendations are for informational purposes only and are not a substitute for professional medical advice. Please consult with your doctor to discuss your results, undergo further tests, and create a comprehensive health plan tailored to your needs.'
            });

            // Append recommendations to the list
            recommendations.forEach(rec => {
                const recEl = document.createElement('div');
                recEl.className = 'flex items-start p-4 bg-gray-50 rounded-lg shadow-sm';
                recEl.innerHTML = `
                    <div class="flex-shrink-0">
                        <i class="fas ${rec.icon} ${rec.color} text-2xl w-8 text-center mt-1"></i>
                    </div>
                    <div class="ml-4">
                        <h4 class="font-bold text-lg">${rec.title}</h4>
                        <p class="text-gray-600">${rec.text}</p>
                    </div>
                `;
                list.appendChild(recEl);
            });
        }

    </script>
</body>
</html>
