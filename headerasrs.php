<nav class="navbar navbar-expand-lg navbar-dark sticky-top">
    <div class="container">
        <a class="navbar-brand" href="main.php"><img src="image/ASR6.png" alt="FlightMatrix Aviation">FlightMatrix Aviation</a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#collapsibleNavbar" aria-controls="collapsibleNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="collapsibleNavbar">
            <?php if (isset($_SESSION['aaid'])) { ?>
                <ul class="navbar-nav ml-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="agent_dashboard.php">Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="loginasrs.php">Logout</a>
                    </li>
                </ul>
            <?php } elseif (isset($_SESSION['uid'])) { ?>
                <ul class="navbar-nav ml-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="book_flight.php">Book</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="my_tickets.php">My Tickets</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="rprofile.php">Profile</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="loginasrs.php">Logout</a>
                    </li>
                </ul>
            <?php } else { ?>
                <ul class="navbar-nav ml-auto align-items-lg-center">
                    <li class="nav-item">
                        <a class="nav-link" href="about.php">About</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-light" href="loginasrs.php">Login</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-light" href="register.php">Register</a>
                    </li>
                </ul>
            <?php } ?>
        </div>
    </div>
</nav>
