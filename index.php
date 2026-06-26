<?php 
session_start(); 
require_once 'config/db_connect.php';

// 1. Fetch Settings (Hero & Branding)
$settings_stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
$settings = $settings_stmt->fetchAll(PDO::FETCH_KEY_PAIR);

// Step 2: Fetch Active Announcement (Siguraduhin na string ang $msg_to_display)
$ann_stmt = $pdo->query("SELECT message FROM announcements WHERE is_active = 1 AND (expiry_date >= CURDATE() OR expiry_date IS NULL) ORDER BY created_at DESC LIMIT 1");
$ann_data = $ann_stmt->fetch(PDO::FETCH_ASSOC);
$msg_to_display = $ann_data ? $ann_data['message'] : "Welcome to CarabaoHub: The Official Provincial Agriculture Management System of Marinduque.";

// 3. Fetch Top News Story
$news_stmt = $pdo->query("SELECT * FROM news_articles ORDER BY created_at DESC LIMIT 1");
$top_story = $news_stmt->fetch();

// 4. Fetch Dynamic Hero Slides
$slides_stmt = $pdo->query("SELECT * FROM hero_slides ORDER BY id ASC");
$hero_slides = $slides_stmt->fetchAll();

// 5. Dynamic Stats Calculation
$count_farmers = $pdo->query("SELECT COUNT(*) FROM farmers")->fetchColumn() ?: 0;

// 6. Professional Weather Fetching
$apiKey = "0de0cf9390fb4487b3125048261304"; // Defined outside to avoid Undefined Variable warning
$location = "Boac,Marinduque"; 

if (isset($_SESSION['w_cache']) && (time() - $_SESSION['w_time'] < 900)) {
    $w_data = $_SESSION['w_cache'];
} else {
    // Siguraduhin na ang URL ay nabubuo nang tama
    $url = "http://api.weatherapi.com/v1/forecast.json?key=$apiKey&q=".urlencode($location)."&days=5&aqi=no";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    $response = curl_exec($ch);
    curl_close($ch);
    
    $w_data = json_decode($response, true);
    if($w_data && !isset($w_data['error'])) {
        $_SESSION['w_cache'] = $w_data;
        $_SESSION['w_time'] = time();
    }
}

// Weather Variables
$current_temp   = isset($w_data['current']) ? round($w_data['current']['temp_c']) : '--';
$condition_text = $w_data['current']['condition']['text'] ?? 'Data Unavailable';
$humidity       = $w_data['current']['humidity'] ?? '0';
$rain_mm        = $w_data['current']['precip_mm'] ?? '0';

// Weather Icon Logic
function getAgriIcon($text) {
    $text = strtolower($text);
    if (strpos($text, 'sun') !== false || strpos($text, 'clear') !== false) return 'fa-sun text-warning';
    if (strpos($text, 'rain') !== false || strpos($text, 'patchy rain') !== false) return 'fa-cloud-showers-heavy text-info';
    if (strpos($text, 'thunder') !== false) return 'fa-bolt text-danger';
    return 'fa-cloud text-secondary';
}
$weather_icon = getAgriIcon($condition_text);
$forecast_days = $w_data['forecast']['forecastday'] ?? [];

// 7. Selling / Marketplace (Farmers' side)
$count_marketplace = $pdo->query("SELECT COUNT(*) FROM marketplace WHERE status = 'Available'")->fetchColumn() ?: 0;

// 8. Buyer Leads (Buyers' side) - Eto yung pinalit natin sa 'products' table error
$count_buyer_leads = $pdo->query("SELECT COUNT(*) FROM buyer_leads WHERE status = 'Open'")->fetchColumn() ?: 0;

include('includes/header.php'); 
?>
<div class="announcement-wrapper shadow-sm">
    <div class="container d-flex align-items-center">
        <div class="announcement-label">
            <span class="badge bg-danger animation-pulse">
                <i class="fa fa-bullhorn me-1"></i> LATEST
            </span>
        </div>
        
        <div class="scroll-container">
            <div class="scroll-text">
                <?php echo htmlspecialchars($msg_to_display); ?> 
                &nbsp;&nbsp;&nbsp; | &nbsp;&nbsp;&nbsp; 
                <?php echo htmlspecialchars($msg_to_display); ?> </div>
        </div>
    </div>
</div>
<style>
/* Announcement Bar Styling */
.announcement-wrapper {
    background: #fff3cd;
    border-bottom: 2px solid #ffeeba;
    padding: 12px 0;
    overflow: hidden;
    position: relative;
    z-index: 1000;
}

.announcement-label {
    position: relative;
    z-index: 10;
    background: #fff3cd; /* Same as wrapper to hide text behind it */
    padding-right: 15px;
}

/* Modern Marquee Replacement using CSS */
.scroll-container {
    flex: 1;
    overflow: hidden;
    white-space: nowrap;
}

.scroll-text {
    display: inline-block;
    padding-left: 100%; /* Simula sa labas ng screen */
    animation: marquee-modern 25s linear infinite;
    color: #856404;
    font-weight: 600;
    font-size: 0.95rem;
}

/* Hover to pause */
.scroll-container:hover .scroll-text {
    animation-play-state: paused;
}

@keyframes marquee-modern {
    0% { transform: translateX(0); }
    100% { transform: translateX(-100%); }
}

.animation-pulse {
    animation: pulse-red 2s infinite;
}

@keyframes pulse-red {
    0% { transform: scale(0.95); }
    70% { transform: scale(1); box-shadow: 0 0 0 10px rgba(220, 53, 69, 0); }
    100% { transform: scale(0.95); }
}
</style>

<div class="container mt-4">
    <div class="row align-items-center mb-5">
        <div class="col-lg-5 py-5">
            <span class="badge rounded-pill bg-success bg-opacity-10 text-success mb-3 px-3 py-2">
                <i class="fa fa-microchip me-1"></i> Powered by Marinduque Provincial Agriculture Office
            </span>
            <h1 class="display-3 fw-bold mt-2" style="color: var(--primary-green); line-height: 1.1;">
                <?php echo $settings['hero_title'] ?? 'Smart <span style="color: var(--primary-blue);">Agri-Solutions</span>.'; ?>
            </h1>
            <p class="lead text-muted mt-3">
                <?php echo $settings['hero_subtitle'] ?? 'The official Provincial Agriculture Office Management System for the heart of the Philippines.'; ?>
            </p>
            <div class="mt-4">
                <button onclick="welcomeAlert()" class="btn btn-green btn-lg px-5 shadow me-2 btn-modern">Explore Hub</button>
                <a href="auth/login.php" class="btn btn-outline-primary btn-lg px-4 btn-modern">Portal Login</a>
            </div>
        </div>

        <div class="col-lg-7">
            <div id="heroSlider" class="carousel slide shadow-lg" data-bs-ride="carousel" style="border-radius:24px; overflow:hidden;">
                <div class="carousel-indicators">
                    <?php if(!empty($hero_slides)): ?>
                        <?php foreach($hero_slides as $index => $slide): ?>
                            <button type="button" data-bs-target="#heroSlider" data-bs-slide-to="<?php echo $index; ?>" class="<?php echo $index === 0 ? 'active' : ''; ?>"></button>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <button type="button" data-bs-target="#heroSlider" data-bs-slide-to="0" class="active"></button>
                    <?php endif; ?>
                </div>
                <div class="carousel-inner">
                    <?php if(!empty($hero_slides)): ?>
                        <?php foreach($hero_slides as $index => $slide): ?>
                            <div class="carousel-item <?php echo $index === 0 ? 'active' : ''; ?>" data-bs-interval="3000">
                                <img src="<?php echo htmlspecialchars($slide['image_path']); ?>" class="d-block w-100" alt="Slider Image" style="height: 450px; object-fit: cover;">
                                <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-4 p-3 backdrop-blur">
                                    <h5 class="fw-bold"><?php echo htmlspecialchars($slide['title']); ?></h5>
                                    <p><?php echo htmlspecialchars($slide['description']); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="carousel-item active">
                            <img src="images/slider/slider1.jpg" class="d-block w-100" alt="Farmer Field" style="height: 450px; object-fit: cover;">
                            <div class="carousel-caption d-none d-md-block bg-dark bg-opacity-50 rounded-4 p-3 backdrop-blur">
                                <h5 class="fw-bold">Agricultural Excellence</h5>
                                <p>Modernizing crop production in Marinduque.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#heroSlider" data-bs-slide="prev">
                    <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Previous</span>
                </button>
                <button class="carousel-control-next" type="button" data-bs-target="#heroSlider" data-bs-slide="next">
                    <span class="carousel-control-next-icon" aria-hidden="true"></span>
                    <span class="visually-hidden">Next</span>
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4 mb-5">
        <div class="col-lg-8">
            <div class="border-start border-4 border-success ps-3 mb-4">
                <h2 class="fw-bold">Agri-News & Success Stories</h2>
                <p class="text-muted">Latest provincial advisories and field updates</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 card-hover">
                <?php if($top_story): ?>
                    <div class="bg-image" style="background-image: url('<?php echo htmlspecialchars($top_story['image_featured']); ?>'); height: 350px; background-size: cover; background-position: center;">
                        <div class="p-3"><span class="badge bg-danger shadow-sm">FEATURED STORY</span></div>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="badge bg-success bg-opacity-10 text-success text-uppercase"><?php echo $top_story['category']; ?></span>
                            <small class="text-muted"><i class="fa fa-calendar me-1"></i> <?php echo date('M d, Y', strtotime($top_story['created_at'])); ?></small>
                        </div>
                        <h3 class="fw-bold"><?php echo htmlspecialchars($top_story['title']); ?></h3>
                        <p class="text-muted"><?php echo substr(strip_tags($top_story['content']), 0, 220); ?>...</p>
                        <a href="news_portal.php?id=<?php echo $top_story['id']; ?>" class="btn btn-green px-4 btn-modern text-white">Read Full Story</a>
                    </div>
                <?php endif; ?>
            </div>

            <div class="row g-3">
				<div class="col-md-6">
					<div class="card border-0 shadow-sm rounded-4 p-3 h-100 d-flex flex-row align-items-center card-hover border-bottom border-primary border-4">
						<div class="bg-primary bg-opacity-10 rounded-3 p-3 me-3 text-primary">
							<i class="fa fa-shop fa-2x"></i>
						</div>
						<div>
							<h4 class="fw-bold mb-0 text-primary"><?php echo number_format($count_marketplace); ?></h4>
							<h6 class="fw-bold mb-1">Items for Sale</h6>
							<p class="small text-muted mb-0">Available products from local farmers.</p>
						</div>
					</div>
				</div>

				<div class="col-md-6">
					<div class="card border-0 shadow-sm rounded-4 p-3 h-100 d-flex flex-row align-items-center card-hover border-bottom border-warning border-4">
						<div class="bg-warning bg-opacity-10 rounded-3 p-3 me-3 text-warning">
							<i class="fa fa-basket-shopping fa-2x"></i>
						</div>
						<div>
							<h4 class="fw-bold mb-0 text-warning"><?php echo number_format($count_buyer_leads); ?></h4>
							<h6 class="fw-bold mb-1">Buyer Requests</h6>
							<p class="small text-muted mb-0">Market demand and buyer postings.</p>
						</div>
					</div>
				</div>
			</div>
        </div>

        <div class="col-lg-4">
            <div class="border-start border-4 border-primary ps-3 mb-4">
                <h2 class="fw-bold">Agri-Weather</h2>
                <p class="text-muted">Live Forecast & Moon Phase</p>
            </div>

            <div class="card border-0 shadow-sm rounded-4 p-4 text-white mb-3" style="background: linear-gradient(135deg, #1a531b 0%, #0d6efd 100%);">
				<div class="d-flex justify-content-between align-items-start">
					<div>
						<h5 class="mb-0 fw-bold">Marinduque</h5>
						<small class="opacity-75">Provincial Forecast</small>
					</div>
					<i class="fa <?php echo $weather_icon; ?> fa-2x"></i>
				</div>
				<div class="text-center my-4">
					<h1 class="display-2 fw-bold mb-0"><?php echo $current_temp; ?>°C</h1>
					<p class="fs-5 fw-light"><?php echo $condition_text; ?></p>
				</div>
				<div class="d-flex justify-content-around border-top border-white border-opacity-25 pt-3">
					<div class="text-center">
						<small class="d-block opacity-75">Rain</small>
						<span class="fw-bold"><?php echo $rain_mm; ?>mm</span>
					</div>
					<div class="text-center">
						<small class="d-block opacity-75">Humidity</small>
						<span class="fw-bold"><?php echo $humidity; ?>%</span>
					</div>
				</div>
			</div>

            <div class="card border-0 shadow-sm rounded-4 p-3 mb-3 bg-dark text-white card-hover">
                <div class="d-flex align-items-center">
                    <div class="me-3 fs-1 text-warning"><i class="fa fa-moon"></i></div>
                    <div>
                        <h6 class="fw-bold mb-0">Lunar Phase: First Quarter</h6>
                        <small class="text-warning">Ideal for planting leafy greens.</small>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm rounded-4 overflow-hidden card-hover">
                <div class="card-header bg-white border-0 py-3">
                    <h6 class="fw-bold mb-0"><i class="fa fa-calendar-week me-2 text-primary"></i> 5-Day Outlook</h6>
                </div>
				<div class="list-group list-group-flush">
				<?php if(!empty($forecast_days)): ?>
					<?php foreach($forecast_days as $day): 
						$condition = strtolower($day['day']['condition']['text']);
						
						// Map the text to a FontAwesome Icon
						$icon_class = 'fa-cloud text-secondary'; // Default
						if (strpos($condition, 'sun') !== false || strpos($condition, 'clear') !== false) {
							$icon_class = 'fa-sun text-warning';
						} elseif (strpos($condition, 'rain') !== false || strpos($condition, 'drizzle') !== false || strpos($condition, 'patchy') !== false) {
							$icon_class = 'fa-cloud-showers-heavy text-info';
						} elseif (strpos($condition, 'thunder') !== false) {
							$icon_class = 'fa-bolt text-danger';
						} elseif (strpos($condition, 'cloud') !== false || strpos($condition, 'overcast') !== false) {
							$icon_class = 'fa-cloud-sun text-muted';
						}
					?>
					<div class="list-group-item d-flex justify-content-between align-items-center py-3 border-0">
						<span class="text-muted fw-bold" style="width: 50px;">
							<?php echo date('D', $day['date_epoch']); ?>
						</span>
						
						<div style="width: 40px; text-align: center;">
							<i class="fa <?php echo $icon_class; ?> fs-4"></i>
						</div>
						
						<span class="fw-bold">
							<?php echo round($day['day']['maxtemp_c']); ?>° / <?php echo round($day['day']['mintemp_c']); ?>°
						</span>
					</div>
					<?php endforeach; ?>
				<?php else: ?>
					<p class="p-3 text-muted small text-center">Using default forecast...</p>
				<?php endif; ?>
			</div>
            </div>
        </div>
    </div>
</div>

<style>
.backdrop-blur {
    backdrop-filter: blur(10px);
    border: 1px solid rgba(255,255,255,0.1);
}
.btn-modern {
    border-radius: 12px !important;
    transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
.btn-modern:hover {
    transform: scale(1.05);
}
.card {
    transition: transform 0.3s ease;
}
.card:hover {
    transform: translateY(-5px);
}
/* Micro-interactions for buttons */
.icon-box {
    font-size: 1.2rem;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
</style>

<script>
function welcomeAlert() {
    Swal.fire({
        title: '<h4 class="fw-bold mb-0">Explore CarabaoHub</h4>',
        icon: 'success',
        html:
            '<p class="text-muted small">Select a destination to start exploring Marinduque\'s agricultural ecosystem.</p>' +
            '<div class="d-grid gap-3 mt-3">' +
                '<button id="goMarket" class="btn btn-lg rounded-4 border-0 shadow-sm p-3 text-start d-flex align-items-center bg-success text-white btn-modern">' +
                    '<div class="icon-box me-3 bg-white text-success rounded-3 px-2 py-1"><i class="fa-solid fa-shop"></i></div>' +
                    '<div><b class="d-block">Public Marketplace</b><small class="opacity-75">Browse local commodities</small></div>' +
                '</button>' +
                '<button id="goNews" class="btn btn-lg rounded-4 border-0 shadow-sm p-3 text-start d-flex align-items-center bg-primary text-white btn-modern">' +
                    '<div class="icon-box me-3 bg-white text-primary rounded-3 px-2 py-1"><i class="fa-solid fa-newspaper"></i></div>' +
                    '<div><b class="d-block">Agri-News Portal</b><small class="opacity-75">Success stories & updates</small></div>' +
                '</button>' +
            '</div>',
        showConfirmButton: false,
        showCloseButton: true,
        background: '#ffffff',
        customClass: {
            popup: 'rounded-5 border-0 shadow-lg p-4',
            closeButton: 'border-0'
        },
        didOpen: () => {
            document.getElementById('goMarket').addEventListener('click', () => {
                window.location.href = 'market_preview.php';
            });
            document.getElementById('goNews').addEventListener('click', () => {
                window.location.href = 'news_portal.php';
            });
        }
    });
}

// Add this to your <script> section
document.querySelectorAll('img').forEach(img => {
    img.onerror = function() {
        this.onerror = null; // Prevent infinite loops
        this.parentElement.innerHTML = '<i class="fa fa-cloud text-secondary fs-4"></i>';
    };
});
</script>

<?php include('includes/footer.php'); ?>