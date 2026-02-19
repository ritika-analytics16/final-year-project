<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GP System - Home</title>
    <style>
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: url('assests/images/bg.jpg') no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            color: black;
            background-color: #D3D3D3;

            animation: backgroundAnimation 20s infinite alternate ease-in-out;
            display: flex;
            flex-direction: column;
        }

        @media screen and (max-width: 768px) {
            body {
                background-attachment: scroll;
                background-size: cover;
            }
        }


        @keyframes backgroundAnimation {
            0% {
                background-size: 100%;
            }
            50% {
                background-size: 110%;
            }
            100% {
                background-size: 100%;
            }
        }

        /* Navigation Bar */
        .navbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px 5%;
            background: rgba(0, 0, 0, 0.7);
            flex-wrap: wrap;
        }

        .navbar h1 {
            margin: 0;
            font-size: 24px;
        }

        .nav-buttons {
            display: flex;
            flex-wrap: nowrap;
            gap: 15px;
        }

        .nav-buttons button {
            background: #28a745;
            color: white;
            padding: 10px 20px;
            border: none;
            cursor: pointer;
            font-size: 16px;
            border-radius: 5px;
            width: 100%;
            max-width: 200px;
        }

        .nav-buttons button:hover {
            background: #218838;
        }

        /* Main Content */
        .content {
            text-align: center;
            margin-top: 40px;
            padding: 20px;
        }

        .content h2 {
            font-size: 4vw;
        }

        .content p {
            font-size: 2vw;
            width: 90%;
            max-width: 600px;
            margin: auto;
        }

        /* News Section */
        .news-section {
            background: rgba(0, 0, 0, 0.8);
            padding: 30px;
            margin: 50px;
            border-radius: 10px;
        }

        .news-section h3 {
            text-align: center;
            font-size: 2.5vw;
            color: white;
        }

        .news-container {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            overflow-x:auto;
            gap: 20px;
            margin-top: 20px;
        }

        .news-card {
            background: white;
            color: black;
            padding: 10px;
            border-radius: 5px;
            max-width: 250px;
        }

        .news-card:hover {
            transform: scale(1.05);
        }

        .news-card h4 {
            margin: 0;
            font-size: 18px;
        }

        .news-card p {
            font-size: 14px;
        }

        /* Footer */
        .footer {
            background: rgba(0, 0, 0, 0.9);
            color: white;
            text-align: center;
            padding: 20px;
            margin-top: auto;
        }

        .footer a {
            color: #28a745;
            text-decoration: none;
            margin: 0 10px;
            font-size: 1.5vw;
        }

        .footer a:hover {
            text-decoration: underline;
        }

        .social-icons {
            margin-top: 10px;
        }

        .social-icons a {
            margin: 0 10px;
            font-size: 2vw;
        }

        /* Responsive Design */
        @media screen and (max-width: 768px) {
            .navbar {
                flex-direction: column;
                text-align: center;
            }
            .nav-buttons {
                flex-direction: row;
                width: 100%;
                justify-content: center;
                align-items: center;
            }
            .news-container {
                flex-direction: column;
                align-items: center;
            }
            .news-card {
                width: 90%;
                max-width: 350px;
            }
            .footer {
                padding: 15px;
            }
        }
    </style>
</head>
<body>

    <!-- Navigation Bar -->
    <div class="navbar">
        <h1 style="color:white;">GP System</h1>
        <div class="nav-buttons">
            <button onclick="window.location.href='login.php'">Login</button>
            <button onclick="window.location.href='dashboard.php'">Register</button>
        </div>
    </div>

    <!-- Hero Section -->
    <div class="content">
        <h2>Welcome to GP System</h2>
        <p>Effortlessly book appointments, manage prescriptions, and stay updated with the latest health news.</p>
    </div>

    

    <!-- Health News Section -->
    <div class="news-section">
    <h3 style="color: white;">Latest Health News</h3>

        <div class="news-container" id="news-container">
            <p>Loading health news...</p>
        </div>
    </div>

    <script>
        async function fetchHealthNews() {
            const newsContainer = document.getElementById("news-container");
            try {
                let response = await fetch('https://newsapi.org/v2/top-headlines?category=health&country=us&apiKey=a6378b364a7c4eb19dc7484860c77daa');
                let data = await response.json();
                newsContainer.innerHTML = "";
                data.articles.slice(0, 3).forEach(article => {
                    let newsItem = `
                        <div class="news-card">
                            <h4>${article.title}</h4>
                            <p>${article.description || "No description available."}</p>
                            <a href="${article.url}" target="_blank">Read more</a>
                        </div>
                    `;
                    newsContainer.innerHTML += newsItem;
                });
            } catch (error) {
                newsContainer.innerHTML = "<p>Failed to load news. Try again later.</p>";
            }
        }

        fetchHealthNews();

        // Auto-refresh news every 5 minutes
    setInterval(fetchHealthNews, 300000); // 300000ms = 5 minutes

    
    </script>
 <!-- Footer Section -->
 <footer class="footer">
        <p>&copy; 2025 GP Appointment System. All Rights Reserved.</p>
        <p>
            <a href="#">Home</a> |
            <a href="#">About Us</a> |
            <a href="#">Contact</a> |
            <a href="#">Privacy Policy</a> |
            <a href="#">Terms & Conditions</a>
        </p>
        <p>📍 123 GP Clinic, London, UK | 📞 +44 1234 567890 | ✉️ support@gpappointments.com</p>
        <div class="social-icons">
            <a href="#" target="_blank">🔗 Facebook</a>
            <a href="#" target="_blank">🔗 Twitter</a>
            <a href="#" target="_blank">🔗 LinkedIn</a>
        </div>
    </footer>
</body>
</html>
