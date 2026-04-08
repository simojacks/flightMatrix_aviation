<?php 
    session_start();
?>
<!DOCTYPE html>
<html>
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>FlightMatrix Aviation - Online Seat Reservation System</title>
  <?php $title="FlightMatrix Aviation | Home Page"; ?>
  <?php require 'head.php'; ?>
  <link rel="stylesheet" href="css/style.css">
</head>

<body>
  <nav class="navbar navbar-expand-lg navbar-dark">
    <a class="navbar-brand" href="main.php">✈️ FlightMatrix Aviation</a>
    <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarContent">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarContent">
      <ul class="navbar-nav ml-auto">
        <li class="nav-item">
          <a class="nav-link active" href="main.php">Home</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="about.php">About</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="contact.php">Contact</a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="loginasrs.php">Login/Register</a>
        </li>
      </ul>
    </div>
  </nav>

  <main>
  <!-- Carousel Banner -->
  <div id="bannerCarousel" class="carousel slide" data-ride="carousel" data-interval="5000">
    <ol class="carousel-indicators">
      <li data-target="#bannerCarousel" data-slide-to="0" class="active"></li>
      <li data-target="#bannerCarousel" data-slide-to="1"></li>
      <li data-target="#bannerCarousel" data-slide-to="2"></li>
    </ol>
    <div class="carousel-inner">
      <div class="carousel-item active">
        <img src="image/ASR1.jpg" alt="Airport Terminal" class="d-block w-100">
      </div>
      <div class="carousel-item">
        <img src="image/ASR2.jpg" alt="Flight Departure" class="d-block w-100">
      </div>
      <div class="carousel-item">
        <img src="image/ASR3.jpg" alt="In-Flight Experience" class="d-block w-100">
      </div>
    </div>
    <a class="carousel-control-prev" href="#bannerCarousel" role="button" data-slide="prev">
      <span class="carousel-control-prev-icon" aria-hidden="true"></span>
    </a>
    <a class="carousel-control-next" href="#bannerCarousel" role="button" data-slide="next">
      <span class="carousel-control-next-icon" aria-hidden="true"></span>
    </a>
  </div>

  <!-- About Section -->
  <section>
    <div class="container-fluid">
      <div class="about-section">
        <h2>Welcome to FlightMatrix Aviation</h2>
        <div class="row">
          <div class="col-lg-5 col-md-6 col-12">
            <div class="about-image">
              <img src="image/ASR4.jpg" alt="About FlightMatrix Aviation" class="img-fluid">
            </div>
          </div>
          <div class="col-lg-7 col-md-6 col-12 about-content">
            <h3>We're Here to Enhance Your Journey</h3>
            <p>
              At FlightMatrix Aviation, we believe every journey counts. We provide a seamless platform 
              for travelers to reserve their preferred seats, manage bookings, and prepare for their flights with ease.
            </p>
            <p>
              Whether you're a frequent flyer or traveling for the first time, our system ensures a smooth, secure, 
              and professional experience from booking to boarding.
            </p>
            <a href="about.php" class="cta-button">Learn More</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Contact Section -->
  <section>
    <div class="container-fluid">
      <div class="contact-section">
        <h2>Get in Touch</h2>
        <p>Have questions? We're here to help!</p>
        <div class="contact-info">
          <p><i class="fas fa-envelope"></i> Email: jacksonmbuthia3@gmail.com</p>
          <p><i class="fas fa-phone"></i> Phone: +254-798-027985</p>
          <p style="margin-top: 20px;">
            <a href="contact.php" class="cta-button">Send Message</a>
          </p>
        </div>
      </div>
    </div>
  </section>
  </main>

  <!-- Picture-in-Picture Video Container -->
  <div class="pip-video-container" id="pipContainer">
    <div class="pip-video-header">
      <h5><i class="fas fa-plane"></i> FlightMatrix Preview</h5>
      <div class="pip-controls">
        <button class="pip-btn" id="minimizeBtn" title="Minimize"><i class="fas fa-minus"></i></button>
        <button class="pip-btn" id="closeBtn" title="Close"><i class="fas fa-times"></i></button>
      </div>
    </div>
    <video id="pipVideo" muted>
      <source src="Vid/Plane%20Landing%20From%20Behind%20-%20Copyright%20Free%20Stock%20Footage%20Clip.mp4" type="video/mp4">
      Your browser does not support the video tag.
    </video>
  </div>

  
  <script>
    // PiP Video Controls
    const pipContainer = document.getElementById('pipContainer');
    const pipVideo = document.getElementById('pipVideo');
    const minimizeBtn = document.getElementById('minimizeBtn');
    const closeBtn = document.getElementById('closeBtn');
    let isMinimized = false;

    // Minimize button
    minimizeBtn.addEventListener('click', function() {
      isMinimized = !isMinimized;
      pipContainer.classList.toggle('minimized');
      minimizeBtn.innerHTML = isMinimized ? '<i class="fas fa-plus"></i>' : '<i class="fas fa-minus"></i>';
      minimizeBtn.title = isMinimized ? 'Expand' : 'Minimize';
    });

    // Close button
    closeBtn.addEventListener('click', function() {
      pipContainer.style.display = 'none';
    });

    // Make PiP draggable
    let pos1 = 0, pos2 = 0, pos3 = 0, pos4 = 0;
    const header = pipContainer.querySelector('.pip-video-header');
    
    header.onmousedown = dragMouseDown;

    function dragMouseDown(e) {
      e.preventDefault();
      pos3 = e.clientX;
      pos4 = e.clientY;
      document.onmouseup = closeDragElement;
      document.onmousemove = elementDrag;
    }

    function elementDrag(e) {
      e.preventDefault();
      pos1 = pos3 - e.clientX;
      pos2 = pos4 - e.clientY;
      pos3 = e.clientX;
      pos4 = e.clientY;
      pipContainer.style.bottom = (pipContainer.offsetParent.offsetHeight - pipContainer.offsetTop - pipContainer.offsetHeight + pos2) + 'px';
      pipContainer.style.right = (pipContainer.offsetParent.offsetWidth - pipContainer.offsetLeft - pipContainer.offsetWidth + pos1) + 'px';
    }

    function closeDragElement() {
      document.onmouseup = null;
      document.onmousemove = null;
    }

    // Auto-play with muted audio
    pipVideo.autoplay = true;
    pipVideo.loop = true;
  </script>

  <?php require 'footer.php'; ?>
</body>
</html>