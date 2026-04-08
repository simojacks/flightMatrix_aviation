<?php
session_start();
require 'file/DbSecure.php';

// Check if agent is logged in
if (!isset($_SESSION['aemail'])) {
    header("location:loginasrs.php?error=Please login first");
    exit;
}

$scanned_data = null;
$booking = null;
$error = null;
$success = null;

// Handle AJAX request for QR code scanning
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'verify_qr') {
        $qr_data = isset($_POST['qr_data']) ? trim($_POST['qr_data']) : null;

        if (!$qr_data) {
            echo json_encode(['success' => false, 'message' => 'No QR data provided']);
            exit;
        }

        // Parse QR code data (format: PNR-SEAT_NUMBER)
        $parts = explode('-', $qr_data);
        if (count($parts) < 2) {
            echo json_encode(['success' => false, 'message' => 'Invalid QR code format']);
            exit;
        }

        $pnr = strtoupper(trim($parts[0]));
        $seat_number = isset($parts[1]) ? trim($parts[1]) : null;

        try {
            $db = new DbSecure();

            // Get booking details using PNR
            $sql = "SELECT pd.*, ub.uid, f.flight_number, f.airline_name, f.departure_city, f.arrival_city,
                           DATE_FORMAT(f.departure_time, '%Y-%m-%d %H:%i') as departure_datetime,
                           s.seat_number, s.seat_class,
                           b.booking_status, b.booking_time,
                           p.full_name, p.email, p.pdf_file
                    FROM passenger_details pd
                    INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                    INNER JOIN flights f ON pd.p_fid = f.flight_id
                    LEFT JOIN bookings b ON b.seat_id IN (
                        SELECT seat_id FROM seats WHERE flight_id = f.flight_id AND seat_number = :seat_number
                    ) AND b.passenger_id = ub.uid
                    LEFT JOIN seats s ON s.flight_id = f.flight_id AND s.seat_number = :seat_number
                    LEFT JOIN passengers p ON ub.uid = p.passenger_id
                    WHERE pd.p_pnr = :pnr
                    LIMIT 1";

            $booking = $db->fetchOne($sql, [
                ':pnr' => $pnr,
                ':seat_number' => $seat_number
            ]);

            if (!$booking) {
                echo json_encode(['success' => false, 'message' => 'Booking not found for PNR: ' . htmlspecialchars($pnr)]);
                $db->disconnect();
                exit;
            }

            // Log the verification action
            $db->logAudit($_SESSION['aemail'], 'AGENT', "Scanned QR code for PNR {$pnr}");

            $db->disconnect();

            // Determine passenger status - show "Ticket Issued" if pdf_file exists
            $passenger_status = $booking['p_status'];
            if (!empty($booking['pdf_file'])) {
                $passenger_status = 'Ticket Issued';
            }

            // Return booking information
            $response = [
                'success' => true,
                'booking' => [
                    'pnr' => $booking['p_pnr'],
                    'passenger_name' => $booking['full_name'],
                    'passenger_email' => $booking['email'],
                    'flight_number' => $booking['flight_number'],
                    'airline' => $booking['airline_name'],
                    'from_city' => $booking['departure_city'],
                    'to_city' => $booking['arrival_city'],
                    'departure' => $booking['departure_datetime'],
                    'seat' => $booking['seat_number'],
                    'seat_class' => $booking['seat_class'],
                    'booking_status' => $booking['booking_status'],
                    'passenger_status' => $passenger_status,
                    'booking_date' => $booking['booking_time']
                ]
            ];

            echo json_encode($response);
            exit;
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
            exit;
        }
    }
}

// Handle manual PNR entry
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['manual_pnr'])) {
    $pnr = isset($_POST['pnr']) ? strtoupper(trim($_POST['pnr'])) : null;

    if (!$pnr) {
        $error = "Please enter a PNR";
    } else {
        try {
            $db = new DbSecure();

            $sql = "SELECT pd.*, ub.uid, f.flight_number, f.airline_name, f.departure_city, f.arrival_city,
                           DATE_FORMAT(f.departure_time, '%Y-%m-%d %H:%i') as departure_datetime,
                           pd.p_seats as seat_number,
                           p.full_name, p.email, p.pdf_file
                    FROM passenger_details pd
                    INNER JOIN user_bookings ub ON pd.p_pnr = ub.p_pnr
                    INNER JOIN flights f ON pd.p_fid = f.flight_id
                    LEFT JOIN passengers p ON ub.uid = p.passenger_id
                    WHERE pd.p_pnr = :pnr
                    LIMIT 1";

            $booking = $db->fetchOne($sql, [':pnr' => $pnr]);

            if (!$booking) {
                $error = "Booking not found for PNR: " . htmlspecialchars($pnr);
            } else {
                $success = "Booking found!";
                $db->logAudit($_SESSION['aemail'], 'AGENT', "Looked up PNR {$pnr}");
            }

            $db->disconnect();
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html>
<?php $title = "FlightMatrix Aviation - QR Code Verification"; ?>
<?php require 'head.php'; ?>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="css/style.css">
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark agent-layout" style="box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37); border-bottom: 2px solid var(--kenya-cyan);">
        <div class="container-fluid">
            <a class="navbar-brand text-cyan agent-layout" href="agent_dashboard.php" style="font-weight: bold; font-size: 1.3em; text-shadow: 0 0 20px rgba(0, 217, 255, 0.5);"><i class="fas fa-plane"></i> FlightMatrix Aviation</a>
            <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarSupportedContent">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="navbarSupportedContent">
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item">
                        <a class="nav-link text-light" href="agent_dashboard.php" style="transition: all 0.3s ease; margin: 0 5px;"><i class="fas fa-chart-line"></i> Dashboard</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-light" href="agent_flights.php" style="transition: all 0.3s ease; margin: 0 5px;"><i class="fas fa-plane-departure"></i> Flights</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-light" href="agent_passengers.php" style="transition: all 0.3s ease; margin: 0 5px;"><i class="fas fa-users"></i> Passengers</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-light" href="agent_payment_verification.php" style="transition: all 0.3s ease; margin: 0 5px;"><i class="fas fa-credit-card"></i> Verify Payments</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-cyan active" href="agent_scan_qr.php" style="transition: all 0.3s ease; margin: 0 5px; border-bottom: 2px solid var(--kenya-cyan);"><i class="fas fa-qrcode"></i> Scan QR Code</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link text-light" href="loginasrs.php" style="transition: all 0.3s ease; margin: 0 5px;"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <main>
        <div class="container-qr">
            <div class="page-title"><i class="fas fa-qrcode"></i> QR Code Booking Verification</div>

            <?php if ($error): ?>
                <div class="alert-message error">
                    <i class="fas fa-exclamation-circle"></i>
                    <span><?php echo htmlspecialchars($error); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert-message success">
                    <i class="fas fa-check-circle"></i>
                    <span><?php echo htmlspecialchars($success); ?></span>
                </div>
            <?php endif; ?>

            <!-- QR Scanner Card -->
            <div class="qr-scanner-card">
                <h2><i class="fas fa-qrcode"></i> Scan Booking QR Code</h2>

                <div class="scanner-section">
                    <video id="video-preview"></video>

                    <div class="scanner-controls">
                        <button class="btn-scan" id="start-scanner-btn" onclick="startScanner()">
                            <i class="fas fa-camera"></i> Start Scanner
                        </button>
                        <button class="btn-reset" id="stop-scanner-btn" style="display:none;" onclick="stopScanner()">
                            <i class="fas fa-stop"></i> Stop Scanner
                        </button>
                    </div>

                    <p style="color: #999; font-size: 0.9em; margin: 0; margin-top: 12px;">
                        <i class="fas fa-info-circle"></i> Enable camera access to scan a booking QR code
                    </p>
                </div>

                <!-- Manual Entry Section -->
                <div class="manual-entry-section">
                    <p><i class="fas fa-keyboard"></i> Or enter PNR manually:</p>
                    <form method="POST" class="pnr-input-group">
                        <input type="text" name="pnr" placeholder="Enter PNR (e.g., ABC123XYZ)" required>
                        <input type="hidden" name="manual_pnr" value="1">
                        <button type="submit"><i class="fas fa-search"></i> Search</button>
                    </form>
                </div>
            </div>

            <!-- Booking Details -->
            <?php if ($booking): ?>
                <div class="booking-details">
                    <h3><i class="fas fa-check-circle"></i> Booking Details</h3>

                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">PNR Code</div>
                            <div class="detail-value"><strong><?php echo htmlspecialchars($booking['p_pnr']); ?></strong></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Passenger Name</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Email Address</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['email']); ?></div>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Flight Number</div>
                            <div class="detail-value"><strong><?php echo htmlspecialchars($booking['flight_number']); ?></strong></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Airline</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['airline_name']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Route</div>
                            <div class="detail-value">
                                <?php echo htmlspecialchars($booking['departure_city']); ?> 
                                <strong>→</strong> 
                                <?php echo htmlspecialchars($booking['arrival_city']); ?>
                            </div>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Departure Date & Time</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['departure_datetime']); ?></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Seat Number</div>
                            <div class="detail-value"><strong><?php echo htmlspecialchars($booking['seat_number'] ?? 'Not assigned'); ?></strong></div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Seat Class</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['seat_class'] ?? 'N/A'); ?></div>
                        </div>
                    </div>

                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Booking Status</div>
                            <div class="detail-value">
                                <?php
                                $booking_status = $booking['booking_status'] ?? $booking['p_status'] ?? 'Unknown';
                                $badge_class = 'pending';
                                if (strpos($booking_status, 'Paid') !== false || strpos($booking_status, 'CONFIRMED') !== false) {
                                    $badge_class = 'confirmed';
                                } elseif (strpos($booking_status, 'Cancelled') !== false) {
                                    $badge_class = 'cancelled';
                                }
                                ?>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($booking_status); ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Passenger Status</div>
                            <div class="detail-value">
                                <?php
                                $passenger_status = $booking['p_status'] ?? 'Unknown';
                                if (!empty($booking['pdf_file'])) {
                                    $passenger_status = 'Ticket Issued';
                                }
                                $badge_class = 'pending';
                                if (strpos($passenger_status, 'Paid') !== false || strpos($passenger_status, 'Ticket Issued') !== false) {
                                    $badge_class = 'confirmed';
                                } elseif (strpos($passenger_status, 'Cancelled') !== false) {
                                    $badge_class = 'cancelled';
                                }
                                ?>
                                <span class="status-badge <?php echo $badge_class; ?>">
                                    <?php echo htmlspecialchars($passenger_status); ?>
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Booking Date</div>
                            <div class="detail-value"><?php echo htmlspecialchars($booking['booking_date'] ?? 'N/A'); ?></div>
                        </div>
                    </div>

                    <div style="margin-top: 30px; text-align: center;">
                        <form method="POST" style="display:inline;">
                            <button type="submit" class="btn-scan" style="width: auto;">
                                <i class="fas fa-redo"></i> Scan Another Booking
                            </button>
                        </form>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.js"></script>
    <script>
        let stream = null;

        function startScanner() {
            const video = document.getElementById('video-preview');
            const startBtn = document.getElementById('start-scanner-btn');
            const stopBtn = document.getElementById('stop-scanner-btn');

            navigator.mediaDevices.getUserMedia({ 
                video: { 
                    facingMode: 'environment',
                    width: { ideal: 640 },
                    height: { ideal: 480 }
                },
                audio: false
            })
                .then(function(s) {
                    stream = s;
                    video.srcObject = stream;
                    video.setAttribute('autoplay', true);
                    video.setAttribute('muted', true);
                    video.setAttribute('playsinline', true);
                    video.style.display = 'block';
                    startBtn.style.display = 'none';
                    stopBtn.style.display = 'block';

                    // Wait for video to be ready
                    setTimeout(function() {
                        scanQRCode(video);
                    }, 500);
                })
                .catch(function(error) {
                    alert('Cannot access camera: ' + error.message);
                    console.error('Camera access error:', error);
                });
        }

        function stopScanner() {
            const video = document.getElementById('video-preview');
            const startBtn = document.getElementById('start-scanner-btn');
            const stopBtn = document.getElementById('stop-scanner-btn');

            if (stream) {
                stream.getTracks().forEach(track => track.stop());
                stream = null;
            }

            video.style.display = 'none';
            startBtn.style.display = 'block';
            stopBtn.style.display = 'none';
        }

        function scanQRCode(video) {
            const canvas = document.createElement('canvas');
            const ctx = canvas.getContext('2d', { willReadFrequently: true });
            let scanning = true;

            const performScan = function() {
                if (!scanning || !video.srcObject) return;

                try {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;

                    if (canvas.width > 0 && canvas.height > 0) {
                        ctx.drawImage(video, 0, 0);
                        const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                        const code = jsQR(imageData.data, canvas.width, canvas.height);

                        if (code && code.data) {
                            scanning = false;
                            stopScanner();
                            verifyQRCode(code.data);
                            return;
                        }
                    }
                } catch (e) {
                    console.error('Scan error:', e);
                }

                if (scanning) {
                    requestAnimationFrame(performScan);
                }
            };

            performScan();
        }

        function verifyQRCode(qrData) {
            $.ajax({
                url: 'agent_scan_qr.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    action: 'verify_qr',
                    qr_data: qrData
                },
                success: function(response) {
                    if (response.success) {
                        displayBookingDetails(response.booking);
                    } else {
                        alert('Error: ' + response.message);
                    }
                },
                error: function() {
                    alert('Error verifying QR code. Please try again.');
                }
            });
        }

        function displayBookingDetails(booking) {
            let html = `
                <div class="booking-details" style="margin-top: 20px;">
                    <h3><i class="fas fa-check-circle"></i> Booking Details</h3>
                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">PNR</div>
                            <div class="detail-value">${booking.pnr}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Passenger Name</div>
                            <div class="detail-value">${booking.passenger_name}</div>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Email</div>
                            <div class="detail-value">${booking.passenger_email}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Flight Number</div>
                            <div class="detail-value">${booking.flight_number}</div>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Route</div>
                            <div class="detail-value">${booking.from_city} → ${booking.to_city}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Departure</div>
                            <div class="detail-value">${booking.departure}</div>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Seat</div>
                            <div class="detail-value">${booking.seat || 'Not assigned'}</div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Seat Class</div>
                            <div class="detail-value">${booking.seat_class || 'N/A'}</div>
                        </div>
                    </div>
                    <div class="detail-row">
                        <div class="detail-item">
                            <div class="detail-label">Booking Status</div>
                            <div class="detail-value">
                                <span class="status-badge ${getStatusClass(booking.booking_status)}">
                                    ${booking.booking_status}
                                </span>
                            </div>
                        </div>
                        <div class="detail-item">
                            <div class="detail-label">Passenger Status</div>
                            <div class="detail-value">
                                <span class="status-badge ${getStatusClass(booking.passenger_status)}">
                                    ${booking.passenger_status}
                                </span>
                            </div>
                        </div>
                    </div>
                    <div style="margin-top: 20px; text-align: center;">
                        <button class="btn-scan" onclick="location.reload()">
                            <i class="fas fa-redo"></i> Scan Another
                        </button>
                    </div>
                </div>
            `;

            // Remove old details if present
            const oldDetails = document.querySelector('.booking-details');
            if (oldDetails) {
                oldDetails.remove();
            }

            // Add new details
            document.querySelector('.container-qr').insertAdjacentHTML('beforeend', html);
        }

        function getStatusClass(status) {
            if (!status) return 'pending';
            if (status.includes('Paid') || status.includes('CONFIRMED') || status.includes('Ticket Issued')) {
                return 'confirmed';
            } else if (status.includes('Cancelled')) {
                return 'cancelled';
            }
            return 'pending';
        }
    </script>

    <?php require 'footer.php'; ?>
</body>

</html>
