<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PMFTCI</title>
</head>
<style>
     body {
    margin: 0;
    font-family: Arial, sans-serif;
    position: relative;
    background-image: url('images/blur.jpg');
    background-size: cover;
    background-position: center;
    height: 100vh;
    overflow: hidden; 
}

nav {
    background-color:#629FAD;
    color: white;
    padding: 10px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    position: relative;
    z-index: 1;
}

.nav-left {
    font-size: 24px;
    font-weight: bold;
    color: #213C51;
}

.nav-right {
    display: flex;
    gap: 15px;
}

.nav-right a {
    color: white;
    text-decoration: none;
    padding: 8px 12px;
    border: 1px solid white;
    border-radius: 4px;
    transition: background-color 0.3s;
}

.nav-right a:hover {
    background-color: #555;
}

.main {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 20px; 
    height: calc(100vh - 60px); 
    box-sizing: border-box; 
}

.content {
    flex: 1;
    text-align: center;
    padding-right: 20px;
    margin-bottom: 10%;
    margin-left: 2%;
}

h5 {
    font-family: 'Georgia', serif;
    font-size: 120px; 
    font-weight: bold;
    color: #213C51;
    margin: 0;
}

p {
    font-family: 'Arial', sans-serif;
    font-size: 18px;
    color: #213C51;
    margin: 10px 0 0 0;
}

.image-container {
    flex: 1;
    text-align: right;
}

img {
    max-width: 80%;
    height: auto;
    margin-top: 10%;
}

/* Responsive styles for mobile and smaller devices */
@media (max-width: 768px) {
    nav {
        flex-direction: column;
        text-align: center;
        padding: 10px;
    }

    .nav-left {
        font-size: 20px;
        margin-bottom: 10px;
    }

    .nav-right {
        justify-content: center;
        gap: 10px;
        flex-wrap: wrap;
    }

    .main {
        flex-direction: column;
        padding: 10px; /* Further reduced for mobile */
        height: calc(100vh - 60px);
        justify-content: flex-start;
    }

    .content {
        text-align: center;
        padding-right: 0;
        margin-bottom: 20px;
    }

    h5 {
        font-size: 50px; /* Further reduced for mobile to fit */
    }

    p {
        font-size: 16px;
    }

    .image-container {
        text-align: center;
    }

    img {
        max-width: 90%;
    }
}

/* Additional breakpoint for very small screens if needed */
@media (max-width: 480px) {
    h5 {
        font-size: 35px; /* Even smaller for very small screens */
    }

    p {
        font-size: 14px;
    }

    .nav-right a {
        padding: 6px 10px;
        font-size: 14px;
    }
}
</style>
<body>
    <nav>
        <div class="nav-left">HRIS PMFTCI</div>
        <div class="nav-right">
            <a href="login.php">Employee Login</a>
            <a href="login.php">Admin Login</a>
        </div>
    </nav>
    <div class="main">
        <div class="content">
            <h5>PMFTCI</h5>
            <p>LEARNED WITHOUT LIMITS</p>
        </div>
        <div class="image-container">
            <img src="images/king.png" alt="king">
        </div>
    </div>
</body>
</html>